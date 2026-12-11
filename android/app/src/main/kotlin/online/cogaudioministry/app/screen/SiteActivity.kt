package online.cogaudioministry.app.screen

import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Bundle
import com.google.androidbrowserhelper.trusted.LauncherActivity
import online.cogaudioministry.app.R
import online.cogaudioministry.app.alarm.RingingActivity
import online.cogaudioministry.app.alarm.RingingService
import online.cogaudioministry.app.duty.RefreshWorker

/** The app icon: opens the site, full screen in the phone's browser, and gets new duties meanwhile. */
class SiteActivity : LauncherActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        if (RingingService.now != null) {
            startActivity(Intent(this, RingingActivity::class.java))
            finish()
        } else if (savedInstanceState == null) {
            RefreshWorker.now(this)
        }
    }

    /** With notifications off, opening the app is how people look for the Stop button. So while it rings, that comes first. */
    override fun shouldLaunchImmediately(): Boolean = RingingService.now == null && super.shouldLaunchImmediately()

    /** The library only takes https addresses. This also takes the http one of a debug build, and still nothing outside our own site. */
    override fun getLaunchingUrl(): Uri {
        val asked = intent.data
        val site = Uri.parse(getString(R.string.site_origin))

        return if (asked != null && asked.scheme == site.scheme && asked.encodedAuthority == site.encodedAuthority) asked else super.getLaunchingUrl()
    }

    companion object {
        fun open(context: Context, page: String): Intent = Intent(context, SiteActivity::class.java)
            .setAction(Intent.ACTION_VIEW)
            .setData(Uri.parse(page))
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
    }
}
