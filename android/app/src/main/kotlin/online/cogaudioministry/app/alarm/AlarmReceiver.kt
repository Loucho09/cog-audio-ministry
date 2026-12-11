package online.cogaudioministry.app.alarm

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent

class AlarmReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        context.startForegroundService(AlarmText.from(intent).putIn(Intent(context, RingingService::class.java)))
    }
}
