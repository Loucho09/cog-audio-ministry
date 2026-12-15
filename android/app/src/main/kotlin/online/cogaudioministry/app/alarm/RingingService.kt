package online.cogaudioministry.app.alarm

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.pm.ServiceInfo
import android.os.Handler
import android.os.IBinder
import android.os.Looper
import android.util.Log
import androidx.core.app.NotificationCompat
import androidx.core.app.ServiceCompat
import online.cogaudioministry.app.R
import online.cogaudioministry.app.Words
import online.cogaudioministry.app.duty.AlarmTimes
import online.cogaudioministry.app.duty.Duty
import online.cogaudioministry.app.duty.DutyAlarm
import online.cogaudioministry.app.duty.RingStyle
import java.time.Instant
import kotlin.concurrent.thread

/** What rings right now. */
sealed interface Ringing {
    data class Duties(val duties: List<Duty>) : Ringing {
        val canSnooze: Boolean get() = duties.any { AlarmTimes.snoozeUntil(it, Instant.now()) != null }
    }

    data object Test : Ringing
}

/**
 * From the moment the alarm goes off: asks the site if the duty is still on, then rings until Stop, Snooze, or [RING_FOR_MILLIS].
 * An alarm that comes while another one rings joins it.
 */
class RingingService : Service() {
    private val alarm by lazy { DutyAlarm.of(this) }
    private val sound by lazy { RingingSound(this) }
    private val clock = Handler(Looper.getMainLooper())
    private val silence = Runnable { stopRinging() }
    private var questions = 0
    private var lastStart = 0

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        lastStart = startId
        when (intent?.action) {
            RING -> {
                inForeground()
                ask(Instant.ofEpochMilli(intent.getLongExtra(FROM, 0)), Instant.ofEpochMilli(intent.getLongExtra(UNTIL, 0)))
            }
            TEST -> {
                inForeground()
                if (now == null) ring(Ringing.Test) else settle()
            }
            SNOOZE -> {
                (now as? Ringing.Duties)?.let { alarm.snooze(it.duties) }
                stopRinging()
            }
            else -> stopRinging()
        }

        return START_NOT_STICKY
    }

    /** The first of these two wins: the answer of the site, or [ASK_FOR_MILLIS] without one. Then it rings, also when something broke. */
    private fun ask(from: Instant, until: Instant) {
        val due = alarm.due(from, until)
        if (due.isEmpty()) return settle()

        Awake.hold(this, ASK_FOR_MILLIS + 10_000)
        questions++
        var decided = false
        fun decide(left: List<Duty>) {
            if (decided) return
            decided = true
            questions--
            if (left.isEmpty()) settle() else ring(Ringing.Duties(left))
        }
        clock.postDelayed({ decide(due) }, ASK_FOR_MILLIS)
        thread(name = "still-on") {
            val left = try {
                alarm.stillOn(due, ASK_FOR_MILLIS.toInt())
            } catch (problem: Exception) {
                Log.w(TAG, "Could not ask the site: ${problem.javaClass.simpleName}")
                due
            }
            clock.post { decide(left) }
        }
    }

    private fun ring(more: Ringing) {
        // The member picked the gentle way: one pop-up like a text message, nothing that keeps ringing.
        if (alarm.style == RingStyle.MESSAGE) {
            message(more)
            return settle()
        }
        val ringing = (now as? Ringing.Duties)?.duties.orEmpty()
        show(if (more is Ringing.Duties) Ringing.Duties((more.duties + ringing).distinctBy { it.id }.sortedBy { it.start }) else more)
        Awake.hold(this, RING_FOR_MILLIS + 10_000)
        inForeground()
        sound.start()
        clock.removeCallbacks(silence)
        clock.postDelayed(silence, RING_FOR_MILLIS)
    }

    private fun stopRinging() {
        clock.removeCallbacks(silence)
        sound.stop()
        show(null)
        settle()
    }

    /** Goes away when nothing rings and no question is open. A start that is still on its way keeps the service. */
    private fun settle() {
        if (now == null && questions == 0) stopSelf(lastStart) else inForeground()
    }

    override fun onDestroy() {
        clock.removeCallbacksAndMessages(null)
        sound.stop()
        show(null)
        Awake.release()
        super.onDestroy()
    }

    private fun inForeground() {
        val ringing = now
        ServiceCompat.startForeground(
            this,
            if (ringing == null) ASKING_ID else RINGING_ID,
            if (ringing == null) askingNotification() else ringingNotification(ringing),
            ServiceInfo.FOREGROUND_SERVICE_TYPE_SYSTEM_EXEMPTED,
        )
    }

    /** Android wants one while we ask. Makes no sound, and Android only shows it after 10 seconds, so nobody sees it. */
    private fun askingNotification(): Notification {
        val words = Words(this)
        channel(ASKING_CHANNEL, words.text(R.string.asking), NotificationManager.IMPORTANCE_LOW)

        return NotificationCompat.Builder(this, ASKING_CHANNEL)
            .setSmallIcon(R.drawable.ic_stat_alarm)
            .setContentTitle(words.text(R.string.asking))
            .setSilent(true)
            .setForegroundServiceBehavior(NotificationCompat.FOREGROUND_SERVICE_DEFERRED)
            .build()
    }

    private fun ringingNotification(ringing: Ringing): Notification {
        val words = Words(this)
        // Silent: the service plays the sound, on the alarm volume.
        channel(RINGING_CHANNEL, words.text(R.string.alarm_title), NotificationManager.IMPORTANCE_HIGH)
        val screen = PendingIntent.getActivity(
            this,
            0,
            Intent(this, RingingActivity::class.java).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK),
            PendingIntent.FLAG_IMMUTABLE,
        )
        val lines = words.lines(ringing)
        val builder = NotificationCompat.Builder(this, RINGING_CHANNEL)
            .setSmallIcon(R.drawable.ic_stat_alarm)
            .setContentTitle(lines.first().title)
            .setContentText(lines.first().detail)
            .setCategory(NotificationCompat.CATEGORY_ALARM)
            .setPriority(NotificationCompat.PRIORITY_MAX)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .setForegroundServiceBehavior(NotificationCompat.FOREGROUND_SERVICE_IMMEDIATE)
            .setOngoing(true)
            // One that joins a ringing one changes the words, and does not slide over the Stop button.
            .setOnlyAlertOnce(true)
            .setContentIntent(screen)
            .setFullScreenIntent(screen, true)
            .setStyle(
                NotificationCompat.BigTextStyle().bigText(
                    // The first one's title is above this already.
                    lines.flatMapIndexed { index, line -> listOf(if (index == 0) "" else line.title, line.detail, line.shortPlace) }
                        .filter { it.isNotEmpty() }.joinToString("\n"),
                ),
            )
            .addAction(0, words.text(R.string.ringing_stop), tap(stop(this), 1))
        if (ringing is Ringing.Duties && ringing.canSnooze) {
            builder.addAction(0, words.text(R.string.ringing_snooze), tap(snooze(this), 2))
        }

        return builder.build()
    }

    /** A pop-up with the phone's notification sound, once. Follows silent mode and Do Not Disturb, and stays in the list until tapped. */
    private fun message(ringing: Ringing) {
        val words = Words(this)
        messageChannel(this)
        val lines = words.lines(ringing)
        val open = packageManager.getLaunchIntentForPackage(packageName)
            ?.let { PendingIntent.getActivity(this, MESSAGE_ID, it, PendingIntent.FLAG_IMMUTABLE) }
        val builder = NotificationCompat.Builder(this, MESSAGE_CHANNEL)
            .setSmallIcon(R.drawable.ic_stat_alarm)
            .setContentTitle(lines.first().title)
            .setContentText(lines.first().detail)
            .setCategory(NotificationCompat.CATEGORY_REMINDER)
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .setAutoCancel(true)
            .setStyle(
                NotificationCompat.BigTextStyle().bigText(
                    lines.flatMapIndexed { index, line -> listOf(if (index == 0) "" else line.title, line.detail, line.shortPlace) }
                        .filter { it.isNotEmpty() }.joinToString("\n"),
                ),
            )
        if (open != null) builder.setContentIntent(open)
        // Without the notifications permission Android drops it quietly; the alarm screen says notifications are off.
        getSystemService(NotificationManager::class.java).notify(MESSAGE_ID, builder.build())
    }

    private fun channel(id: String, name: String, importance: Int) = getSystemService(NotificationManager::class.java)
        .createNotificationChannel(NotificationChannel(id, name, importance).apply { setSound(null, null) })

    private fun tap(intent: Intent, number: Int) = PendingIntent.getService(this, number, intent, PendingIntent.FLAG_IMMUTABLE)

    companion object {
        const val RINGING_CHANNEL = "duty-alarm"
        const val MESSAGE_CHANNEL = "duty-message"
        private const val MESSAGE_ID = 3
        private const val ASKING_CHANNEL = "duty-alarm-asking"
        private const val TAG = "CogAudioAlarm"
        private const val RINGING_ID = 1
        private const val ASKING_ID = 2
        private const val RING_FOR_MILLIS = 5 * 60_000L
        private const val ASK_FOR_MILLIS = 5_000L
        private const val RING = "ring"
        private const val TEST = "test"
        private const val STOP = "stop"
        private const val SNOOZE = "snooze"
        private const val FROM = "from"
        private const val UNTIL = "until"

        /** Null when nothing rings. Only changed and read on the main thread. */
        var now: Ringing? = null
            private set

        /** The open ringing screen. Called on the main thread when [now] changed. */
        var onChange: (() -> Unit)? = null

        private fun show(ringing: Ringing?) {
            if (now == ringing) return
            now = ringing
            onChange?.invoke()
        }

        /** Rings for what is due between [from] and [until]. */
        fun ring(context: Context, from: Instant, until: Instant): Intent = intent(context, RING)
            .putExtra(FROM, from.toEpochMilli())
            .putExtra(UNTIL, until.toEpochMilli())

        fun test(context: Context): Intent = intent(context, TEST)

        /**
         * The channel of the message pop-ups: high importance, so it pops up, with the phone's default notification sound. Android keeps the
         * member's own changes (sound, vibration) when this runs again. The alarm screen opens its settings for "Change the sound".
         */
        fun messageChannel(context: Context) = context.getSystemService(NotificationManager::class.java).createNotificationChannel(
            NotificationChannel(MESSAGE_CHANNEL, Words(context).text(R.string.message_channel), NotificationManager.IMPORTANCE_HIGH),
        )

        fun stop(context: Context): Intent = intent(context, STOP)

        fun snooze(context: Context): Intent = intent(context, SNOOZE)

        private fun intent(context: Context, action: String) = Intent(context, RingingService::class.java).setAction(action)
    }
}
