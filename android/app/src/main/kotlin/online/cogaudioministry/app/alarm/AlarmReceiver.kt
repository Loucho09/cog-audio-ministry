package online.cogaudioministry.app.alarm

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import online.cogaudioministry.app.duty.DutyAlarm
import java.time.Instant

/** An alarm of this app went off. */
class AlarmReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        Awake.hold(context, 10_000)

        if (intent.action == TEST) {
            context.startForegroundService(RingingService.test(context))
            return
        }

        val from = Instant.ofEpochMilli(intent.getLongExtra(AT, 0L).takeIf { it > 0 } ?: return)
        val now = maxOf(from, Instant.now())
        try {
            context.startForegroundService(RingingService.ring(context, from, now))
        } finally {
            // Whatever happens to this ring, the next one is set. The service looks for everything up to `now`, so nothing falls in between.
            DutyAlarm.of(context).wentOff(now)
        }
    }

    companion object {
        private const val RING = "ring"
        private const val TEST = "test"
        private const val AT = "at"

        fun ring(context: Context, at: Instant? = null): Intent =
            Intent(context, AlarmReceiver::class.java).setAction(RING).putExtra(AT, at?.toEpochMilli() ?: 0L)

        fun test(context: Context): Intent = Intent(context, AlarmReceiver::class.java).setAction(TEST)
    }
}
