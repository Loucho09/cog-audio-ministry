package online.cogaudioministry.app.alarm

import android.app.AlarmManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent

/** The words on the alarm screen. */
data class AlarmText(val title: String, val detail: String) {
    fun putIn(intent: Intent): Intent = intent.putExtra(TITLE, title).putExtra(DETAIL, detail)

    companion object {
        private const val TITLE = "title"
        private const val DETAIL = "detail"

        fun from(intent: Intent?) = AlarmText(
            intent?.getStringExtra(TITLE).orEmpty(),
            intent?.getStringExtra(DETAIL).orEmpty(),
        )
    }
}

/** Sets the one alarm of this app. A new one replaces the last one. */
object Alarm {
    fun set(context: Context, atMillis: Long, text: AlarmText) {
        val ring = PendingIntent.getBroadcast(
            context,
            0,
            text.putIn(Intent(context, AlarmReceiver::class.java)),
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )
        val openApp = PendingIntent.getActivity(
            context,
            0,
            context.packageManager.getLaunchIntentForPackage(context.packageName)!!,
            PendingIntent.FLAG_IMMUTABLE,
        )

        // The only kind of alarm that battery saving never delays.
        context.getSystemService(AlarmManager::class.java)
            .setAlarmClock(AlarmManager.AlarmClockInfo(atMillis, openApp), ring)
    }
}
