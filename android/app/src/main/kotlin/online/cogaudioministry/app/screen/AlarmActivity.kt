package online.cogaudioministry.app.screen

import android.Manifest
import android.app.Activity
import android.app.AlarmManager
import android.app.NotificationManager
import android.content.ActivityNotFoundException
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.media.AudioManager
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.provider.Settings
import android.view.View
import android.view.ViewGroup
import android.widget.Button
import android.widget.LinearLayout
import android.widget.RadioGroup
import android.widget.Switch
import android.widget.TextView
import androidx.annotation.StringRes
import online.cogaudioministry.app.R
import online.cogaudioministry.app.Words
import online.cogaudioministry.app.arrival.Arrivals
import online.cogaudioministry.app.alarm.RingingActivity
import online.cogaudioministry.app.alarm.RingingService
import online.cogaudioministry.app.alarm.byService
import online.cogaudioministry.app.duty.AlarmState
import online.cogaudioministry.app.duty.DutyAlarm
import online.cogaudioministry.app.duty.Early
import online.cogaudioministry.app.duty.PhoneAlarm
import online.cogaudioministry.app.duty.RefreshWorker
import online.cogaudioministry.app.duty.Ring
import online.cogaudioministry.app.duty.RingStyle
import java.time.Instant
import java.time.ZoneId
import kotlin.concurrent.thread

/** Turn the duty alarm on or off, pick how early, see the next one, and fix what keeps it from ringing. */
class AlarmActivity : Activity() {
    private lateinit var alarm: DutyAlarm
    private lateinit var words: Words
    private var tagalog: Boolean? = null
    private var updateDismissed = false
    private val show = { show() }

    override fun attachBaseContext(base: Context) {
        words = Words(base)
        tagalog = DutyAlarm.of(base).tagalog
        super.attachBaseContext(words.context)
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        alarm = DutyAlarm.of(this)
        setContentView(R.layout.alarm)
        title = getString(R.string.alarm_title)

        findViewById<Switch>(R.id.alarm_switch).setOnClickListener { if ((it as Switch).isChecked) turnOn() else alarm.turnOff() }
        findViewById<RadioGroup>(R.id.early).apply {
            // Side by side does not fit with large letters.
            if (resources.configuration.fontScale > 1.15f) stack()
            setOnCheckedChangeListener { _, id -> EARLY[id]?.takeIf { it != alarm.state().early }?.let(alarm::ringEarly) }
        }
        findViewById<RadioGroup>(R.id.style).setOnCheckedChangeListener { _, id ->
            STYLE[id]?.takeIf { it != alarm.state().style }?.let(alarm::ringAs)
        }
        findViewById<View>(R.id.change_sound).setOnClickListener {
            RingingService.messageChannel(this)
            openFirst(
                Intent(Settings.ACTION_CHANNEL_NOTIFICATION_SETTINGS)
                    .putExtra(Settings.EXTRA_APP_PACKAGE, packageName)
                    .putExtra(Settings.EXTRA_CHANNEL_ID, RingingService.MESSAGE_CHANNEL),
                Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, packageName),
            )
        }
        findViewById<View>(R.id.test).setOnClickListener {
            PhoneAlarm(this).setTest(Instant.now().plusSeconds(TEST_SECONDS))
            say(getString(R.string.test_set, TEST_SECONDS))
        }
        findViewById<View>(R.id.background).setOnClickListener { openFirst(*batterySettings()) }
    }

    override fun onStart() {
        super.onStart()
        alarm.listen(show)
        checkArrivals()
        RefreshWorker.now(this)
    }

    override fun onResume() {
        super.onResume()
        // With notifications off, this is the only way to the Stop button.
        if (RingingService.now != null) startActivity(Intent(this, RingingActivity::class.java))
        show()
    }

    override fun onStop() {
        alarm.stopListening(show)
        super.onStop()
    }

    private fun turnOn() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
            checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            requestPermissions(arrayOf(Manifest.permission.POST_NOTIFICATIONS), ASK_NOTIFICATIONS)
        } else {
            connect()
        }
    }

    /** Also goes on after "no": the alarm still sounds, and the screen says what is missing. */
    override fun onRequestPermissionsResult(requestCode: Int, permissions: Array<out String>, grantResults: IntArray) {
        when (requestCode) {
            ASK_NOTIFICATIONS -> connect()
            ASK_LOCATION, ASK_BACKGROUND -> checkArrivals()
        }
    }

    /** Church arrival alerts: asks the site which churches to watch, then shows where things stand. */
    private fun checkArrivals() {
        thread(name = "arrival-check") {
            try {
                Arrivals.of(this).refresh()
            } catch (_: Exception) {
            }
            runOnUiThread { if (!isFinishing && !isDestroyed) showArrival() }
        }
    }

    /** The arrival card: what is still missing, one step at a time, with its button. */
    private fun showArrival() {
        val arrivals = Arrivals.of(this)
        val step: Triple<Int, Int?, (() -> Unit)?> = when {
            !arrivals.siteOn -> Triple(R.string.arrival_off, R.string.arrival_turn_on, { startActivity(SiteActivity.open(this, alarm.arrivalPage)) })
            !arrivals.hasLocation -> Triple(
                R.string.arrival_need_location,
                R.string.arrival_allow,
                { requestPermissions(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION), ASK_LOCATION) },
            )
            !arrivals.hasBackground && Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q -> Triple(
                R.string.arrival_need_background,
                R.string.arrival_allow_always,
                { requestPermissions(arrayOf(Manifest.permission.ACCESS_BACKGROUND_LOCATION), ASK_BACKGROUND) },
            )
            else -> Triple(if (arrivals.watching) R.string.arrival_on else R.string.arrival_waiting, null, null)
        }
        val (text, button, action) = step
        findViewById<TextView>(R.id.arrival_text).setText(text)
        findViewById<Button>(R.id.arrival_button).apply {
            visibility = if (button == null) View.GONE else View.VISIBLE
            if (button != null) setText(button)
            setOnClickListener { action?.invoke() }
        }
    }

    private fun connect() = startActivity(SiteActivity.open(this, alarm.startConnecting()))

    private fun show() {
        // The site changed the language.
        if (alarm.tagalog != tagalog) return recreate()

        val state = alarm.state()
        findViewById<Switch>(R.id.alarm_switch).apply {
            isChecked = state.on
            isEnabled = state.step != AlarmState.Step.CONNECTING
        }
        findViewById<View>(R.id.when_on).visibility = if (state.on) View.VISIBLE else View.GONE
        findViewById<RadioGroup>(R.id.early).check(EARLY.entries.first { it.value == state.early }.key)
        findViewById<RadioGroup>(R.id.style).check(STYLE.entries.first { it.value == state.style }.key)
        val message = state.style == RingStyle.MESSAGE
        findViewById<TextView>(R.id.style_hint).setText(if (message) R.string.style_message_hint else R.string.style_alarm_hint)
        findViewById<View>(R.id.change_sound).visibility = if (message) View.VISIBLE else View.GONE
        findViewById<TextView>(R.id.next_time).text =
            state.next?.let(words::time) ?: getString(if (state.hasDuties) R.string.next_none else R.string.next_unknown)
        findViewById<TextView>(R.id.next_duties).showOrHide(
            state.next?.duties?.byService()?.joinToString("\n") { call -> (listOf(call.service) + call.duties).filter { it.isNotEmpty() }.joinToString(", ") },
        )
        findViewById<View>(R.id.other_zone).visibility = if (state.next?.let(::isElsewhere) == true) View.VISIBLE else View.GONE
        say(
            when (state.step) {
                AlarmState.Step.NONE -> null
                AlarmState.Step.WAITING_FOR_SITE -> getString(R.string.step_waiting)
                AlarmState.Step.CONNECTING -> getString(R.string.step_connecting)
                AlarmState.Step.FAILED -> getString(R.string.step_failed)
                AlarmState.Step.DISCONNECTED -> getString(R.string.step_disconnected)
            },
        )
        showNotices(state)
    }

    /** Is this phone's clock in another time zone than the services? */
    private fun isElsewhere(ring: Ring): Boolean =
        ring.duties.any { ZoneId.systemDefault().rules.getOffset(it.start) != it.startsAt.offset }

    private fun say(text: String?) = findViewById<TextView>(R.id.status).showOrHide(text)

    private fun TextView.showOrHide(text: String?) {
        if (this.text.toString() != text.orEmpty()) this.text = text.orEmpty()
        visibility = if (text.isNullOrEmpty()) View.GONE else View.VISIBLE
    }

    private class Notice(@param:StringRes val text: Int, @param:StringRes val button: Int, val pages: List<Intent>, @param:StringRes val later: Int? = null)

    /** Cards for alarm problems and the v4 update prompt. The update prompt has an explicit Later choice. */
    private fun showNotices(state: AlarmState) {
        val list = findViewById<ViewGroup>(R.id.notices)
        list.removeAllViews()
        for (notice in notices(state)) {
            val row = layoutInflater.inflate(R.layout.notice_row, list, false)
            row.findViewById<TextView>(R.id.notice_text).setText(notice.text)
            row.findViewById<Button>(R.id.notice_button).apply {
                setText(notice.button)
                setOnClickListener { openFirst(*notice.pages.toTypedArray()) }
            }
            row.findViewById<Button>(R.id.notice_later).apply {
                notice.later?.let {
                    visibility = View.VISIBLE
                    setText(it)
                    setOnClickListener {
                        updateDismissed = true
                        show()
                    }
                }
            }
            list.addView(row)
        }
    }

    private fun notices(state: AlarmState): List<Notice> = buildList {
        if (state.on) {
            // The alarm volume only matters for the full alarm; a message uses the notification sound and silent mode on purpose.
            if (state.style == RingStyle.ALARM && getSystemService(AudioManager::class.java).getStreamVolume(AudioManager.STREAM_ALARM) == 0) {
                add(Notice(R.string.missing_volume, R.string.missing_volume_fix, listOf(Intent(Settings.ACTION_SOUND_SETTINGS), Intent(Settings.ACTION_SETTINGS))))
            }
            missing(state.style).mapTo(this) { (text, settings) -> Notice(text, R.string.missing_fix, listOf(settings, appSettings())) }
        }
        if (state.newVersion && !updateDismissed) {
            add(Notice(R.string.new_version, R.string.new_version_update, listOf(SiteActivity.open(this@AlarmActivity, alarm.downloadPage)), R.string.new_version_later))
        }
    }

    private fun missing(style: RingStyle): List<Pair<Int, Intent>> = buildList {
        val notices = getSystemService(NotificationManager::class.java)
        val channel = if (style == RingStyle.MESSAGE) RingingService.MESSAGE_CHANNEL else RingingService.RINGING_CHANNEL
        val channelOff = notices.getNotificationChannel(channel)?.importance == NotificationManager.IMPORTANCE_NONE
        if (!notices.areNotificationsEnabled() || channelOff) {
            add(R.string.missing_notifications to Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, packageName))
        }
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S && !getSystemService(AlarmManager::class.java).canScheduleExactAlarms()) {
            add(R.string.missing_alarms to Intent(Settings.ACTION_REQUEST_SCHEDULE_EXACT_ALARM, thisApp()))
        }
        if (style == RingStyle.ALARM && Build.VERSION.SDK_INT >= Build.VERSION_CODES.UPSIDE_DOWN_CAKE && !notices.canUseFullScreenIntent()) {
            add(R.string.missing_full_screen to Intent(Settings.ACTION_MANAGE_APP_USE_FULL_SCREEN_INTENT, thisApp()))
        }
    }

    /** First the battery page of this app, which not every phone opens, then the app's own page: that one has "Battery" on it. */
    private fun batterySettings() = arrayOf(Intent("android.settings.VIEW_ADVANCED_POWER_USAGE_DETAIL", thisApp()), appSettings())

    private fun appSettings() = Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, thisApp())

    private fun thisApp() = Uri.fromParts("package", packageName, null)

    private fun openFirst(vararg pages: Intent) {
        for (page in pages) {
            try {
                return startActivity(page)
            } catch (_: ActivityNotFoundException) {
            } catch (_: SecurityException) {
            }
        }
    }

    private fun RadioGroup.stack() {
        orientation = LinearLayout.VERTICAL
        for (index in 0 until childCount) {
            getChildAt(index).layoutParams = RadioGroup.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT)
        }
    }

    private companion object {
        const val ASK_NOTIFICATIONS = 1
        const val ASK_LOCATION = 2
        const val ASK_BACKGROUND = 3
        const val TEST_SECONDS = 10L
        val STYLE = mapOf(R.id.style_alarm to RingStyle.ALARM, R.id.style_message to RingStyle.MESSAGE)
        val EARLY = mapOf(R.id.early_two_hours to Early.TWO_HOURS, R.id.early_one_hour to Early.ONE_HOUR, R.id.early_half_hour to Early.HALF_HOUR)
    }
}
