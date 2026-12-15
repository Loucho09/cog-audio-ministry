package online.cogaudioministry.app.screen

import android.app.Activity
import android.content.ActivityNotFoundException
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Bundle
import android.view.View
import android.widget.TextView
import online.cogaudioministry.app.R
import online.cogaudioministry.app.Words
import online.cogaudioministry.app.update.UpdateCheck
import kotlin.concurrent.thread

/** "Update needed": shown instead of the site while the site has a newer app. The duty alarm keeps ringing meanwhile; it does not need this screen. */
class UpdateActivity : Activity() {
    private lateinit var check: UpdateCheck
    private var asking = false

    override fun attachBaseContext(base: Context) {
        super.attachBaseContext(Words(base).context)
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        check = UpdateCheck(this)
        setContentView(R.layout.update)

        findViewById<View>(R.id.update_download).setOnClickListener { download() }
        findViewById<View>(R.id.update_check).setOnClickListener { ask(saying = true) }
    }

    override fun onResume() {
        super.onResume()
        show()
        // Back from installing, or the site took the update back: check without a word.
        ask(saying = false)
    }

    private fun show() {
        val latest = check.latest
        findViewById<TextView>(R.id.update_versions).text = latest?.name
            ?.let { getString(R.string.update_versions, check.ownName, it) }
            ?: getString(R.string.update_this_phone, check.ownName)
        findViewById<TextView>(R.id.update_about).text = latest?.message ?: getString(R.string.update_about)
        findViewById<View>(R.id.update_download).visibility = if (latest?.downloadUrl != null) View.VISIBLE else View.GONE
    }

    private fun download() {
        val url = check.latest?.downloadUrl ?: return
        try {
            // The phone's browser downloads the file; Android then asks to install it.
            startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)).addCategory(Intent.CATEGORY_BROWSABLE))
        } catch (_: ActivityNotFoundException) {
            say(getString(R.string.update_cant_open))
        }
    }

    private fun ask(saying: Boolean) {
        if (asking) return
        asking = true
        if (saying) say(getString(R.string.update_checking))
        thread {
            val answer = check.ask(UpdateCheck.CHECK_MILLIS)
            runOnUiThread {
                asking = false
                if (isFinishing || isDestroyed) return@runOnUiThread
                when {
                    answer != null && !answer.mustUpdate -> openSite()
                    answer == null -> if (saying) say(getString(R.string.update_offline))
                    else -> {
                        show()
                        if (saying) say(getString(R.string.update_still_old))
                    }
                }
            }
        }
    }

    private fun openSite() {
        startActivity(Intent(this, SiteActivity::class.java))
        finish()
    }

    private fun say(text: String) {
        findViewById<TextView>(R.id.update_status).apply {
            this.text = text
            visibility = View.VISIBLE
        }
    }
}
