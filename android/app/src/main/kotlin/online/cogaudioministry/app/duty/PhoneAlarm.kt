package online.cogaudioministry.app.duty

import android.app.AlarmManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.util.Log
import online.cogaudioministry.app.alarm.AlarmReceiver
import online.cogaudioministry.app.screen.AlarmActivity
import java.time.Instant

/** Sets alarms on the phone: one for the next ring, and one for the test. A new one replaces the last one. */
class PhoneAlarm(private val context: Context) {
    private val alarms = context.getSystemService(AlarmManager::class.java)

    /** Null: no alarm. */
    fun set(at: Instant?) {
        if (at == null) alarms.cancel(pending(AlarmReceiver.ring(context))) else set(at, AlarmReceiver.ring(context, at))
    }

    fun setTest(at: Instant) = set(at, AlarmReceiver.test(context))

    /** An alarm clock: the only kind that battery saving never delays. */
    private fun set(at: Instant, ring: Intent) {
        val screen = PendingIntent.getActivity(context, 0, Intent(context, AlarmActivity::class.java), PendingIntent.FLAG_IMMUTABLE)
        try {
            alarms.setAlarmClock(AlarmManager.AlarmClockInfo(at.toEpochMilli(), screen), pending(ring))
        } catch (problem: SecurityException) {
            // Android 12: the member can take this away. The alarm screen says so, and the alarm is set again when it comes back.
            Log.w("CogAudioAlarm", "Not allowed to set an alarm", problem)
        }
    }

    private fun pending(ring: Intent) =
        PendingIntent.getBroadcast(context, 0, ring, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
}
