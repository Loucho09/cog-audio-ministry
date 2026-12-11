package online.cogaudioministry.app.alarm

import android.app.Activity
import android.content.Intent
import android.os.Build
import android.os.Bundle
import android.view.Gravity
import android.view.WindowManager
import android.widget.Button
import android.widget.LinearLayout
import android.widget.TextView
import online.cogaudioministry.app.R
import java.lang.ref.WeakReference

/** Plain screen for the proof. The real one comes with slice 4. */
class RingingActivity : Activity() {
    private lateinit var title: TextView
    private lateinit var detail: TextView

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O_MR1) {
            // Android 8.0 does not know showWhenLocked and turnScreenOn in the manifest yet.
            @Suppress("DEPRECATION")
            window.addFlags(WindowManager.LayoutParams.FLAG_SHOW_WHEN_LOCKED or WindowManager.LayoutParams.FLAG_TURN_SCREEN_ON)
        }
        window.addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)

        title = TextView(this).apply { textSize = 30f }
        detail = TextView(this).apply { textSize = 18f }
        val stop = Button(this).apply {
            text = getString(R.string.alarm_stop)
            textSize = 22f
            setOnClickListener {
                startService(RingingService.stopIntent(this@RingingActivity))
                finishAndRemoveTask()
            }
        }
        setContentView(
            LinearLayout(this).apply {
                orientation = LinearLayout.VERTICAL
                gravity = Gravity.CENTER
                fitsSystemWindows = true
                setPadding(64, 64, 64, 64)
                addView(title)
                addView(detail)
                addView(stop)
            },
        )
        show(intent)
        open = WeakReference(this)
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        show(intent)
    }

    private fun show(intent: Intent) = AlarmText.from(intent).let {
        title.text = it.title
        detail.text = it.detail
    }

    companion object {
        private var open: WeakReference<RingingActivity>? = null

        /** The ringing ended by itself or from the notification. */
        fun closeOpenScreen() {
            open?.get()?.finishAndRemoveTask()
            open = null
        }
    }
}
