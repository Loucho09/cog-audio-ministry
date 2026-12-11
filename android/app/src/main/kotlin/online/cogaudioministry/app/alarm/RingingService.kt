package online.cogaudioministry.app.alarm

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.pm.ServiceInfo
import android.media.AudioAttributes
import android.media.MediaPlayer
import android.media.RingtoneManager
import android.os.Handler
import android.os.IBinder
import android.os.Looper
import android.os.PowerManager
import android.util.Log
import androidx.core.app.NotificationCompat
import androidx.core.app.ServiceCompat
import online.cogaudioministry.app.R

/** Rings until someone taps Stop, or for [RING_FOR_MILLIS]. */
class RingingService : Service() {
    private val clock = Handler(Looper.getMainLooper())
    private var player: MediaPlayer? = null
    private var awake: PowerManager.WakeLock? = null

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        if (intent?.action == STOP) {
            stopSelf()
            return START_NOT_STICKY
        }

        ServiceCompat.startForeground(
            this,
            NOTIFICATION_ID,
            notification(AlarmText.from(intent)),
            ServiceInfo.FOREGROUND_SERVICE_TYPE_SYSTEM_EXEMPTED,
        )
        stayAwake()
        playSound()
        clock.removeCallbacksAndMessages(null)
        clock.postDelayed(::stopSelf, RING_FOR_MILLIS)

        return START_NOT_STICKY
    }

    override fun onDestroy() {
        clock.removeCallbacksAndMessages(null)
        player?.release()
        player = null
        awake?.takeIf { it.isHeld }?.release()
        RingingActivity.closeOpenScreen()
        super.onDestroy()
    }

    private fun stayAwake() {
        if (awake != null) return
        awake = getSystemService(PowerManager::class.java)
            .newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "cogaudio:ringing")
            .apply { acquire(RING_FOR_MILLIS + 10_000) }
    }

    /** Alarm volume, so silent mode does not matter. Tries the next sound when the phone cannot play one. */
    private fun playSound() {
        if (player != null) return
        val sounds = listOf(RingtoneManager.TYPE_ALARM, RingtoneManager.TYPE_RINGTONE, RingtoneManager.TYPE_NOTIFICATION)
        for (uri in sounds.mapNotNull { RingtoneManager.getActualDefaultRingtoneUri(this, it) }) {
            val candidate = MediaPlayer()
            try {
                candidate.setAudioAttributes(
                    AudioAttributes.Builder()
                        .setUsage(AudioAttributes.USAGE_ALARM)
                        .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                        .build(),
                )
                candidate.setDataSource(this, uri)
                candidate.isLooping = true
                candidate.prepare()
                candidate.start()
                player = candidate
                return
            } catch (problem: Exception) {
                candidate.release()
                Log.w(TAG, "Cannot play $uri", problem)
            }
        }
        Log.e(TAG, "This phone has no sound to play")
    }

    private fun notification(text: AlarmText): Notification {
        getSystemService(NotificationManager::class.java).createNotificationChannel(
            // Silent: the service plays the sound, on the alarm volume.
            NotificationChannel(CHANNEL, getString(R.string.alarm_channel), NotificationManager.IMPORTANCE_HIGH)
                .apply { setSound(null, null) },
        )
        val screen = PendingIntent.getActivity(
            this,
            0,
            text.putIn(Intent(this, RingingActivity::class.java)).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK),
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )
        val stop = PendingIntent.getService(this, 1, stopIntent(this), PendingIntent.FLAG_IMMUTABLE)

        return NotificationCompat.Builder(this, CHANNEL)
            .setSmallIcon(R.drawable.ic_stat_alarm)
            .setContentTitle(text.title)
            .setContentText(text.detail)
            .setCategory(NotificationCompat.CATEGORY_ALARM)
            .setPriority(NotificationCompat.PRIORITY_MAX)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .setForegroundServiceBehavior(NotificationCompat.FOREGROUND_SERVICE_IMMEDIATE)
            .setOngoing(true)
            .setContentIntent(screen)
            .setFullScreenIntent(screen, true)
            .addAction(0, getString(R.string.alarm_stop), stop)
            .build()
    }

    companion object {
        private const val TAG = "CogAudioAlarm"
        private const val CHANNEL = "duty-alarm"
        private const val NOTIFICATION_ID = 1
        private const val STOP = "stop"
        private const val RING_FOR_MILLIS = 5 * 60_000L

        fun stopIntent(context: Context): Intent = Intent(context, RingingService::class.java).setAction(STOP)
    }
}
