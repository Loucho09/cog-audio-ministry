package online.cogaudioministry.app.duty

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent

/** The phone forgot or moved its alarms: restart, app update, another time or time zone, permission given back. Set them again and ask the site. */
class RestartReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        DutyAlarm.of(context).rearm()
        RefreshWorker.now(context)
    }
}
