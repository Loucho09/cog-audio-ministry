package online.cogaudioministry.app.duty

import android.annotation.SuppressLint
import android.content.Context
import android.os.Handler
import android.os.Looper
import android.util.Base64
import androidx.core.content.pm.PackageInfoCompat
import online.cogaudioministry.app.R
import online.cogaudioministry.app.arrival.Arrivals
import java.security.MessageDigest
import java.security.SecureRandom
import java.time.Duration
import java.time.Instant
import java.util.concurrent.CopyOnWriteArraySet
import kotlin.concurrent.thread

/** What the alarm screen shows. */
data class AlarmState(
    val on: Boolean,
    val step: Step,
    val early: Early,
    val style: RingStyle,
    val next: Ring?,
    /** False while the phone never got an answer from the site. */
    val hasDuties: Boolean,
    /** The site has a newer version of this app. */
    val newVersion: Boolean,
) {
    enum class Step { NONE, WAITING_FOR_SITE, CONNECTING, FAILED, DISCONNECTED }
}

/** Only a higher number than this app's own. The site says 0 when it does not know. */
fun isNewer(latest: Long, own: Long): Boolean = latest > own

/**
 * The duty alarm of this phone. Screens, receivers and the background job only call this class.
 *
 * It connects the phone, keeps the duties of the member, and after every change sets the phone's one alarm for the next ring.
 * [refresh] and [stillOn] ask the site and block; everything else returns at once.
 */
class DutyAlarm private constructor(private val context: Context) {
    private val store = PhoneStore(context)
    private val site = Site(context.getString(R.string.site_origin))
    private val phone = PhoneAlarm(context)
    private val ownVersion = PackageInfoCompat.getLongVersionCode(context.packageManager.getPackageInfo(context.packageName, 0))
    private val main = Handler(Looper.getMainLooper())
    private val listeners = CopyOnWriteArraySet<() -> Unit>()

    // Questions to the site are numbered, so a slow old answer never replaces a newer one.
    private var asked = 0L
    private var answered = 0L
    private var step = AlarmState.Step.NONE

    val isOn: Boolean get() = store.on

    /** This phone's key for the site's other app features (church arrival alerts). Null while off or before the first unlock. */
    val phoneKey: String? @Synchronized get() = if (store.on && !store.locked) store.key else null

    /** Null until the site told us: then the phone's own language counts. */
    val tagalog: Boolean? get() = store.tagalog

    @Synchronized
    fun state() = AlarmState(
        on = store.on,
        step = when {
            step != AlarmState.Step.NONE || store.on -> step
            store.verifier != null -> AlarmState.Step.WAITING_FOR_SITE
            store.removedBySite -> AlarmState.Step.DISCONNECTED
            else -> AlarmState.Step.NONE
        },
        early = store.early,
        style = store.style,
        next = times().next(Instant.now()),
        hasDuties = store.list != null,
        newVersion = isNewer(store.list?.latestVersion ?: 0, ownVersion),
    )

    /** The page of the site where a newer version is. */
    val downloadPage: String get() = site.downloadPage

    /** Settings on the site, at the church arrival alerts card. */
    val arrivalPage: String get() = site.arrivalPage

    /** [changed] is called on the main thread after every change. */
    fun listen(changed: () -> Unit) {
        listeners.add(changed)
    }

    fun stopListening(changed: () -> Unit) {
        listeners.remove(changed)
    }

    /** Makes a new secret for this try. Returns the page of the site to open. */
    @Synchronized
    fun startConnecting(): String {
        val verifier = base64Url(ByteArray(32).also { SecureRandom().nextBytes(it) })
        store.verifier = verifier
        store.removedBySite = false
        step = AlarmState.Step.NONE
        changed()

        return site.connectPage(base64Url(MessageDigest.getInstance("SHA-256").digest(verifier.toByteArray())))
    }

    /**
     * The site opened the app with [code]. Anyone can do that, so without a waiting secret nothing happens. One try at a time, and the secret
     * goes only when the site accepted it: a junk link from another app cannot spoil the member's real one (its code is useless without the secret).
     */
    @Synchronized
    fun finishConnecting(code: String?) {
        if (code == null || !CODE.matches(code) || step == AlarmState.Step.CONNECTING) return
        val verifier = store.verifier ?: return
        step = AlarmState.Step.CONNECTING
        changed()

        thread(name = "connect") {
            val key = try {
                site.pair(code, verifier)
            } catch (_: Exception) {
                null
            }
            if (connected(key, verifier)) refresh()
        }
    }

    @Synchronized
    private fun connected(key: String?, verifier: String): Boolean {
        // Turned off, or started again with a new secret, while the site was thinking.
        if (store.verifier != verifier) return false
        if (key != null) {
            store.verifier = null
            store.disconnect()
            store.key = key
            store.on = true
            store.removedBySite = false
            answered = asked
        }
        step = if (key != null) AlarmState.Step.NONE else AlarmState.Step.FAILED
        rearm()
        if (key != null) RefreshWorker.start(context)

        return key != null
    }

    /** Gets the duties from the site. False when there was no answer: then the old ones stay. */
    fun refresh(): Boolean = ask(null) !is DutiesAnswer.NoAnswer

    /** Asks the site, right before ringing, what is left of [due]. Without an answer that is everything. */
    fun stillOn(due: List<Duty>, timeoutMillis: Int): List<Duty> = when (val answer = ask(timeoutMillis)) {
        is DutiesAnswer.Duties -> synchronized(this) {
            AlarmTimes(answer.list.duties, store.early, store.snoozed).stillOn(due, Instant.now())
        }
        DutiesAnswer.NotConnected -> emptyList()
        DutiesAnswer.NoAnswer -> due
    }

    /** What to ring for when the alarm of [from] goes off. */
    @Synchronized
    fun due(from: Instant, now: Instant): List<Duty> = if (store.on) times().due(from, now) else emptyList()

    /** Sets the alarm again from what the phone knows. */
    @Synchronized
    fun rearm() {
        val now = Instant.now()
        val times = times()
        // [wentOff] moves this one on, so one in the past did not ring yet. It is on its way to us, or the phone was off. Set again, it rings now.
        val stillToRing = store.alarmAt?.takeIf { it <= now && (it > now - ON_ITS_WAY || times.missed(it, now)) }
        setAlarm(stillToRing ?: times.next(now)?.at)
    }

    /** The alarm went off: sets the next one, later than [now]. */
    @Synchronized
    fun wentOff(now: Instant) = setAlarm(times().next(now)?.at)

    private fun setAlarm(at: Instant?) {
        store.alarmAt = at.takeIf { store.on }
        phone.set(store.alarmAt)
        changed()
    }

    @Synchronized
    fun ringEarly(early: Early) {
        store.early = early
        rearm()
    }

    /** Only how it looks and sounds changes; the times stay, so the phone's alarm stays as it is. */
    @Synchronized
    fun ringAs(style: RingStyle) {
        store.style = style
        changed()
    }

    val style: RingStyle get() = store.style

    @Synchronized
    fun snooze(duties: List<Duty>) {
        store.snoozed = times().snooze(duties, Instant.now())
        rearm()
    }

    /** Works offline too: the phone forgets its key, so it cannot be used any more. */
    @Synchronized
    fun turnOff() {
        val key = store.key
        forget(bySite = false)
        if (key != null) thread(name = "disconnect") { site.disconnect(key) }
    }

    private fun ask(timeoutMillis: Int?): DutiesAnswer {
        val key: String
        val number: Long
        synchronized(this) {
            if (!store.on) return DutiesAnswer.NotConnected
            if (store.locked) return DutiesAnswer.NoAnswer
            key = store.key ?: return DutiesAnswer.NotConnected.also { forget(bySite = true) }
            number = ++asked
        }

        val answer = if (timeoutMillis == null) site.duties(key) else site.duties(key, timeoutMillis)

        return synchronized(this) {
            when {
                // Turned off, or connected again, while the site was thinking.
                !store.on -> DutiesAnswer.NotConnected
                store.key != key -> DutiesAnswer.NoAnswer
                else -> answer.also { take(it, number) }
            }
        }
    }

    private fun take(answer: DutiesAnswer, number: Long) {
        if (number <= answered) return
        when (answer) {
            is DutiesAnswer.Duties -> {
                answered = number
                store.list = answer.list
                store.tagalog = answer.list.tagalog
                rearm()
            }
            DutiesAnswer.NotConnected -> {
                answered = number
                forget(bySite = true)
            }
            DutiesAnswer.NoAnswer -> Unit
        }
    }

    private fun forget(bySite: Boolean) {
        store.disconnect()
        store.verifier = null
        store.removedBySite = bySite
        step = AlarmState.Step.NONE
        RefreshWorker.stop(context)
        Arrivals.of(context).stop()
        rearm()
    }

    private fun times() = AlarmTimes(store.list?.duties.orEmpty(), store.early, store.snoozed)

    private fun changed() {
        main.post { listeners.forEach { it() } }
    }

    private fun base64Url(bytes: ByteArray) = Base64.encodeToString(bytes, Base64.URL_SAFE or Base64.NO_PADDING or Base64.NO_WRAP)

    companion object {
        private val ON_ITS_WAY = Duration.ofMinutes(1)
        private val CODE = Regex("[A-Za-z0-9]{20,100}")

        @SuppressLint("StaticFieldLeak") // Only ever holds the application context.
        @Volatile
        private var only: DutyAlarm? = null

        fun of(context: Context): DutyAlarm = only ?: synchronized(this) {
            only ?: DutyAlarm(context.applicationContext).also { only = it }
        }
    }
}
