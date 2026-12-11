package online.cogaudioministry.app.alarm

import android.content.Context
import android.os.PowerManager
import android.os.SystemClock

/** Keeps the phone awake from the moment the alarm goes off until the ringing ends. A call never shortens an earlier one. */
object Awake {
    private var lock: PowerManager.WakeLock? = null
    private var until = 0L

    @Synchronized
    fun hold(context: Context, millis: Long) {
        val lock = lock ?: context.applicationContext.getSystemService(PowerManager::class.java)
            .newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "cogaudio:ringing")
            .apply { setReferenceCounted(false) }
            .also { lock = it }
        val now = SystemClock.elapsedRealtime()
        until = maxOf(until, now + millis)
        lock.acquire(until - now)
    }

    @Synchronized
    fun release() {
        until = 0L
        lock?.takeIf { it.isHeld }?.release()
    }
}
