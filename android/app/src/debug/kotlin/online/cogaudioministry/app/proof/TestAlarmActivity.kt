package online.cogaudioministry.app.proof

import android.Manifest
import android.app.Activity
import android.app.AlarmManager
import android.app.NotificationManager
import android.os.Build
import android.os.Bundle
import android.text.format.DateFormat
import android.widget.Button
import android.widget.LinearLayout
import android.widget.TextView
import online.cogaudioministry.app.alarm.Alarm
import online.cogaudioministry.app.alarm.AlarmText
import java.util.Date

/** Debug builds only: rings a test alarm some seconds from now. */
class TestAlarmActivity : Activity() {
    private lateinit var status: TextView

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        status = TextView(this).apply { textSize = 18f }
        setContentView(
            LinearLayout(this).apply {
                orientation = LinearLayout.VERTICAL
                fitsSystemWindows = true
                setPadding(48, 48, 48, 48)
                addView(status)
                for (seconds in listOf(15, 60, 120)) {
                    addView(
                        Button(context).apply {
                            text = "Ring in $seconds seconds"
                            setOnClickListener { ringIn(seconds) }
                        },
                    )
                }
            },
        )
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            requestPermissions(arrayOf(Manifest.permission.POST_NOTIFICATIONS), 0)
        }
    }

    override fun onResume() {
        super.onResume()
        status.text = permissions()
    }

    private fun ringIn(seconds: Int) {
        val at = System.currentTimeMillis() + seconds * 1000L
        Alarm.set(this, at, AlarmText("Test alarm", "Set to ring at ${time(at)}"))
        status.text = "Rings at ${time(at)}\n${permissions()}"
    }

    private fun time(at: Long) = DateFormat.format("HH:mm:ss", Date(at))

    private fun permissions(): String {
        val alarms = getSystemService(AlarmManager::class.java)
        val notices = getSystemService(NotificationManager::class.java)
        val exact = Build.VERSION.SDK_INT < Build.VERSION_CODES.S || alarms.canScheduleExactAlarms()
        val fullScreen = Build.VERSION.SDK_INT < Build.VERSION_CODES.UPSIDE_DOWN_CAKE || notices.canUseFullScreenIntent()

        return "Exact alarms allowed: $exact\nFull screen allowed: $fullScreen\nNotifications allowed: ${notices.areNotificationsEnabled()}"
    }
}
