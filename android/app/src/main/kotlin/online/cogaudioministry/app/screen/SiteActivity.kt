package online.cogaudioministry.app.screen

import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import com.google.androidbrowserhelper.trusted.LauncherActivity
import online.cogaudioministry.app.R
import online.cogaudioministry.app.alarm.RingingActivity
import online.cogaudioministry.app.alarm.RingingService
import online.cogaudioministry.app.duty.RefreshWorker
import online.cogaudioministry.app.update.UpdateCheck
import kotlin.concurrent.thread

/**
 * The app icon: opens the site, full screen in the phone's browser, and gets new duties meanwhile.
 * When the site has a newer app, it shows "Update needed" (UpdateActivity) instead of the site.
 */
class SiteActivity : LauncherActivity() {
    private val update by lazy { UpdateCheck(this) }
    private var decided = false

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        if (RingingService.now != null) {
            startActivity(Intent(this, RingingActivity::class.java))
            finish()
            return
        }
        if (savedInstanceState == null) RefreshWorker.now(this)
        if (isFinishing) return

        when {
            update.needed -> showUpdate()
            update.stale -> askThenDecide()
            // The site is opening already. This answer counts from the next opening.
            else -> thread { update.ask(UpdateCheck.CHECK_MILLIS) }
        }
    }

    /**
     * With notifications off, opening the app is how people look for the Stop button. So while it rings, that comes first.
     * Not either while this app is too old, or before we know whether it is: then [onCreate] decides.
     */
    override fun shouldLaunchImmediately(): Boolean =
        RingingService.now == null && !update.needed && !update.stale && super.shouldLaunchImmediately()

    /** Asks the site for a short while. Without an answer in time, the last one decides, so offline the app still opens. */
    private fun askThenDecide() {
        val main = Handler(Looper.getMainLooper())
        main.postDelayed({ decide() }, UpdateCheck.QUICK_MILLIS.toLong())
        thread {
            update.ask(UpdateCheck.QUICK_MILLIS)
            main.post { decide() }
        }
    }

    private fun decide() {
        if (decided || isFinishing || isDestroyed) return
        decided = true
        if (update.needed) showUpdate() else launchTwa()
    }

    private fun showUpdate() {
        startActivity(Intent(this, UpdateActivity::class.java))
        finish()
    }

    /** The library only takes https addresses. This also takes the http one of a debug build, and still nothing outside our own site. */
    override fun getLaunchingUrl(): Uri {
        val asked = intent.data
        val site = Uri.parse(getString(R.string.site_origin))

        val page = if (asked != null && asked.scheme == site.scheme && asked.encodedAuthority == site.encodedAuthority) asked else super.getLaunchingUrl()

        // Tells the website inside the app which version this is, for its update prompts (x-app-version-check). It removes it from the address.
        return page.buildUpon().appendQueryParameter("cog_app_version", update.ownVersion.toString()).build()
    }

    companion object {
        fun open(context: Context, page: String): Intent = Intent(context, SiteActivity::class.java)
            .setAction(Intent.ACTION_VIEW)
            .setData(Uri.parse(page))
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
    }
}
