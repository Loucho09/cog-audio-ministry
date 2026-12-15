package online.cogaudioministry.app.duty

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import online.cogaudioministry.app.arrival.Arrivals

/** The phone forgot or moved its alarms: restart, app update, another time or time zone, permission given back. Set them again and ask the site. */
class RestartReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        DutyAlarm.of(context).rearm()
        // Android forgets the church areas at a restart; the refresh below sets them again.
        Arrivals.of(context).forgetWatching()
        RefreshWorker.now(context)
    }
}
