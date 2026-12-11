package online.cogaudioministry.app.alarm

import android.app.Activity
import android.content.Context
import android.content.Intent
import android.media.AudioManager
import android.os.Build
import android.os.Bundle
import android.view.View
import android.view.ViewGroup
import android.view.WindowManager
import android.widget.TextView
import androidx.annotation.IdRes
import online.cogaudioministry.app.R
import online.cogaudioministry.app.Words

/** Shows what rings, also on a locked phone. Closes when the ringing ends. */
class RingingActivity : Activity() {
    private val show = { show() }

    override fun attachBaseContext(base: Context) = super.attachBaseContext(Words(base).context)

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O_MR1) {
            // Android 8.0 does not know showWhenLocked and turnScreenOn in the manifest yet.
            @Suppress("DEPRECATION")
            window.addFlags(WindowManager.LayoutParams.FLAG_SHOW_WHEN_LOCKED or WindowManager.LayoutParams.FLAG_TURN_SCREEN_ON)
        }
        window.addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)
        volumeControlStream = AudioManager.STREAM_ALARM

        setContentView(R.layout.ringing)
        findViewById<View>(R.id.stop).setOnClickListener { startService(RingingService.stop(this)) }
        findViewById<View>(R.id.snooze).setOnClickListener { startService(RingingService.snooze(this)) }
        RingingService.onChange = show
        show()
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        show()
    }

    override fun onDestroy() {
        if (RingingService.onChange === show) RingingService.onChange = null
        super.onDestroy()
    }

    private fun show() {
        val ringing = RingingService.now ?: return finishAndRemoveTask()
        val list = findViewById<ViewGroup>(R.id.ringing_list)
        list.removeAllViews()
        for (line in Words(this).lines(ringing)) {
            val row = layoutInflater.inflate(R.layout.ringing_row, list, false)
            row.say(R.id.row_time, line.time)
            row.say(R.id.row_service, line.service)
            row.say(R.id.row_duty, line.duty)
            row.say(R.id.row_arrive, line.arrive)
            row.say(R.id.row_place, line.place)
            list.addView(row)
        }
        findViewById<View>(R.id.snooze).visibility =
            if (ringing is Ringing.Duties && ringing.canSnooze) View.VISIBLE else View.GONE
    }

    private fun View.say(@IdRes id: Int, text: String) = findViewById<TextView>(id).let {
        it.text = text
        it.visibility = if (text.isEmpty()) View.GONE else View.VISIBLE
    }
}
