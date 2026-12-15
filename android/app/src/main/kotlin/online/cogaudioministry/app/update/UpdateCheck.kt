package online.cogaudioministry.app.update

import android.content.Context
import androidx.core.content.pm.PackageInfoCompat
import online.cogaudioministry.app.R
import online.cogaudioministry.app.duty.Site

/** Asks the site whether this app must update (Admin > App versions) and remembers its answer, so opening the app offline still knows. Never call [ask] from the main thread. */
class UpdateCheck(context: Context) {
    private val app = context.applicationContext
    private val saved = app.getSharedPreferences("app-update", Context.MODE_PRIVATE)
    private val site = Site(app.getString(R.string.site_origin))

    val ownVersion: Long = PackageInfoCompat.getLongVersionCode(app.packageManager.getPackageInfo(app.packageName, 0))

    val ownName: String = app.packageManager.getPackageInfo(app.packageName, 0).versionName.orEmpty()

    /** The last good answer for this version of the app, or null before the first one (an answer for an older version no longer counts). */
    val latest: LatestApp? get() = saved.getString("latest", null)?.takeIf { saved.getLong("for-version", -1) == ownVersion }?.let { LatestApp.from(it) }

    /** True when the last answer says this phone must update. */
    val needed: Boolean get() = latest?.mustUpdate == true

    /** True when the last answer is too old to open the site on alone. */
    val stale: Boolean get() = System.currentTimeMillis() - saved.getLong("asked-at", 0) !in 0..FRESH_MILLIS

    /** Asks the site. Null when it did not answer; then the last answer stays. */
    fun ask(timeoutMillis: Int): LatestApp? {
        val answer = site.versionCheck(ownVersion, timeoutMillis)?.let { LatestApp.from(it) } ?: return null
        saved.edit().putString("latest", answer.json).putLong("for-version", ownVersion).putLong("asked-at", System.currentTimeMillis()).apply()

        return answer
    }

    companion object {
        private const val FRESH_MILLIS = 30 * 60 * 1000L

        /** On opening the app, only this long for an answer. Offline usually fails at once. */
        const val QUICK_MILLIS = 2_500

        const val CHECK_MILLIS = 15_000
    }
}
