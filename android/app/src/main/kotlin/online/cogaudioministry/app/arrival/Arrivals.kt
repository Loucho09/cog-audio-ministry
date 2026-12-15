package online.cogaudioministry.app.arrival

import android.Manifest
import android.annotation.SuppressLint
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import androidx.core.app.NotificationCompat
import com.google.android.gms.location.Geofence
import com.google.android.gms.location.GeofencingRequest
import com.google.android.gms.location.LocationServices
import com.google.android.gms.tasks.Tasks
import online.cogaudioministry.app.R
import online.cogaudioministry.app.Words
import online.cogaudioministry.app.duty.DutyAlarm
import online.cogaudioministry.app.duty.Site
import online.cogaudioministry.app.screen.SiteActivity
import org.json.JSONException
import org.json.JSONObject
import java.util.concurrent.TimeUnit

/**
 * Church arrival alerts on this phone (brain/Features/arrival-alerts.md). Android watches the church areas itself; the site only hears
 * "arrived at church X" and answers whether to show its welcome, at most once per church in its cooldown. Uses the duty alarm's phone key.
 * [refresh] and [arrived] block: never call them from the main thread.
 */
class Arrivals private constructor(private val context: Context) {
    private val origin = context.getString(R.string.site_origin)
    private val site = Site(origin)
    private val saved = context.createDeviceProtectedStorageContext().getSharedPreferences("arrival", Context.MODE_PRIVATE)
    private val fences by lazy { LocationServices.getGeofencingClient(context) }

    /** The member turned arrival alerts on, on the site (as the site said last time). */
    val siteOn: Boolean get() = saved.getBoolean("on", false)

    val hasLocation: Boolean get() = allowed(Manifest.permission.ACCESS_FINE_LOCATION)

    /** Android 10 and later also need "Allow all the time", or nothing happens while the app is closed. */
    val hasBackground: Boolean
        get() = Build.VERSION.SDK_INT < Build.VERSION_CODES.Q || allowed(Manifest.permission.ACCESS_BACKGROUND_LOCATION)

    val watching: Boolean get() = !saved.getString(WATCHING, null).isNullOrEmpty()

    /** Asks the site which churches to watch, and sets Android's areas when they changed. Without an answer nothing changes. */
    fun refresh() {
        val key = DutyAlarm.of(context).phoneKey ?: return stop()
        val answer = site.arrivalAreas(key) ?: return
        val (on, areas) = parseAreas(answer) ?: return
        saved.edit().putBoolean("on", on).commit()
        if (!on || areas.isEmpty() || !hasLocation || !hasBackground) return stop()
        val summary = Area.summary(areas)
        if (summary != saved.getString(WATCHING, null)) watch(areas, summary)
    }

    /** Android said the member walked into [church]'s area. Shows the site's welcome, when the site says to. */
    fun arrived(church: Long) {
        val key = DutyAlarm.of(context).phoneKey ?: return
        val answer = site.arrived(key, church, ARRIVED_TIMEOUT_MILLIS) ?: return
        parseWelcome(answer)?.let { show(church, it) }
    }

    /** Android forgets its areas at a restart and sometimes when location was off: set them again at the next [refresh]. */
    fun forgetWatching() {
        saved.edit().remove(WATCHING).commit()
    }

    /** Stops watching. Also when the duty alarm is turned off, since the phone key is gone then. */
    fun stop() {
        if (saved.contains(WATCHING)) {
            try {
                fences.removeGeofences(areasIntent())
            } catch (_: Exception) {
            }
        }
        forgetWatching()
    }

    @SuppressLint("MissingPermission") // Checked in refresh().
    private fun watch(areas: List<Area>, summary: String) {
        val request = GeofencingRequest.Builder()
            // Only walking in counts, not already being there when the alerts are turned on.
            .setInitialTrigger(0)
            .addGeofences(
                areas.map {
                    Geofence.Builder()
                        .setRequestId(PREFIX + it.church)
                        .setCircularRegion(it.latitude, it.longitude, it.radius)
                        .setExpirationDuration(Geofence.NEVER_EXPIRE)
                        .setTransitionTypes(Geofence.GEOFENCE_TRANSITION_ENTER)
                        .setNotificationResponsiveness(RESPONSIVENESS_MILLIS)
                        .build()
                },
            )
            .build()
        try {
            Tasks.await(fences.removeGeofences(areasIntent()), WAIT_SECONDS, TimeUnit.SECONDS)
            Tasks.await(fences.addGeofences(request, areasIntent()), WAIT_SECONDS, TimeUnit.SECONDS)
            saved.edit().putString(WATCHING, summary).commit()
        } catch (_: Exception) {
            // Location off, permission taken back, or Play services busy: the next refresh tries again.
            forgetWatching()
        }
    }

    private fun show(church: Long, welcome: Welcome) {
        val words = Words(context).context
        val notices = context.getSystemService(NotificationManager::class.java)
        notices.createNotificationChannel(
            NotificationChannel(CHANNEL, words.getString(R.string.arrival_channel), NotificationManager.IMPORTANCE_DEFAULT),
        )
        val open = when {
            welcome.link == null -> context.packageManager.getLaunchIntentForPackage(context.packageName)
            welcome.link.startsWith("$origin/") -> SiteActivity.open(context, welcome.link)
            else -> Intent(Intent.ACTION_VIEW, Uri.parse(welcome.link)).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
        }
        val notice = NotificationCompat.Builder(context, CHANNEL)
            .setSmallIcon(R.drawable.ic_stat_alarm)
            .setContentTitle(welcome.title)
            .setContentText(welcome.message.ifEmpty { null })
            .setStyle(NotificationCompat.BigTextStyle().bigText(welcome.message))
            .setCategory(NotificationCompat.CATEGORY_RECOMMENDATION)
            .setAutoCancel(true)
            .apply { open?.let { setContentIntent(PendingIntent.getActivity(context, church.toInt(), it, PendingIntent.FLAG_IMMUTABLE or PendingIntent.FLAG_UPDATE_CURRENT)) } }
            .build()
        try {
            notices.notify(NOTICE_BASE + (church % 1000).toInt(), notice)
        } catch (_: SecurityException) {
            // Notifications not allowed: nothing to show.
        }
    }

    /** Play services adds the event to this intent, so it must be mutable. */
    private fun areasIntent(): PendingIntent = PendingIntent.getBroadcast(
        context,
        0,
        Intent(context, ArrivalReceiver::class.java),
        PendingIntent.FLAG_UPDATE_CURRENT or (if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) PendingIntent.FLAG_MUTABLE else 0),
    )

    private fun allowed(permission: String) = context.checkSelfPermission(permission) == PackageManager.PERMISSION_GRANTED

    private fun parseAreas(json: String): Pair<Boolean, List<Area>>? = try {
        val answer = JSONObject(json)
        val rows = answer.getJSONArray("areas")
        val areas = (0 until rows.length()).mapNotNull { rows.optJSONObject(it) }.mapNotNull {
            Area.of(it.optLong("id", -1), it.optDouble("latitude"), it.optDouble("longitude"), it.optInt("radius", 0))
        }.take(Area.MOST)
        answer.getBoolean("on") to areas
    } catch (_: JSONException) {
        null
    }

    private fun parseWelcome(json: String): Welcome? = try {
        val answer = JSONObject(json)
        if (!answer.optBoolean("show", false)) {
            null
        } else {
            Welcome.of(answer.text("title"), answer.text("message"), answer.text("link"), origin)
        }
    } catch (_: JSONException) {
        null
    }

    private fun JSONObject.text(name: String): String? = if (isNull(name)) null else optString(name)

    companion object {
        const val CHANNEL = "arrival-welcome"
        private const val PREFIX = "church-"
        private const val WATCHING = "watching"
        private const val NOTICE_BASE = 4000
        private const val WAIT_SECONDS = 20L
        private const val ARRIVED_TIMEOUT_MILLIS = 8_000
        // Up to two minutes late is fine for a welcome, and saves battery.
        private const val RESPONSIVENESS_MILLIS = 120_000

        /** The church of one of our areas, or null. */
        fun churchOf(requestId: String): Long? = requestId.removePrefix(PREFIX).takeIf { requestId.startsWith(PREFIX) }?.toLongOrNull()

        @Volatile
        private var only: Arrivals? = null

        fun of(context: Context): Arrivals = only ?: synchronized(this) {
            only ?: Arrivals(context.applicationContext).also { only = it }
        }
    }
}
