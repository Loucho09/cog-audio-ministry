package online.cogaudioministry.app.duty

import android.content.Context
import android.content.SharedPreferences
import android.os.UserManager
import java.time.Instant

/**
 * What this phone remembers, in the app's private storage and outside backups (res/xml/data_extraction_rules.xml).
 *
 * Two places. The key and the waiting verifier are only readable once the phone was unlocked after a restart. The duties are readable before
 * that too, so a phone that restarted at night still rings.
 */
class PhoneStore(private val context: Context) {
    private val open: SharedPreferences =
        context.createDeviceProtectedStorageContext().getSharedPreferences("duty-alarm", Context.MODE_PRIVATE)

    /** Null until the first unlock after a restart. */
    private val secret: SharedPreferences?
        get() = if (locked) null else context.getSharedPreferences("duty-alarm-key", Context.MODE_PRIVATE)

    val locked: Boolean get() = !context.getSystemService(UserManager::class.java).isUserUnlocked

    var key: String?
        get() = secret?.getString("key", null)
        set(value) = secret.put("key", value)

    /** Waits for the code of the site. */
    var verifier: String?
        get() = secret?.getString("verifier", null)
        set(value) = secret.put("verifier", value)

    var on: Boolean
        get() = open.getBoolean("on", false)
        set(value) = open.edit().putBoolean("on", value).save()

    /** The site no longer knows this phone, and the member was not told yet. */
    var removedBySite: Boolean
        get() = open.getBoolean("removed-by-site", false)
        set(value) = open.edit().putBoolean("removed-by-site", value).save()

    var early: Early
        get() = Early.entries.firstOrNull { it.name == open.getString("early", null) } ?: Early.DEFAULT
        set(value) = open.put("early", value.name)

    var style: RingStyle
        get() = RingStyle.entries.firstOrNull { it.name == open.getString("style", null) } ?: RingStyle.DEFAULT
        set(value) = open.put("style", value.name)

    /** The last good answer of the site. Null when there was none yet. */
    var list: DutyList?
        get() = open.getString("list", null)?.let { DutyList.from(it) }
        set(value) = open.put("list", value?.json)

    var tagalog: Boolean?
        get() = if (open.contains("tagalog")) open.getBoolean("tagalog", false) else null
        set(value) = open.edit().apply { if (value == null) remove("tagalog") else putBoolean("tagalog", value) }.save()

    /** When the phone's alarm goes off. Null when there is none. */
    var alarmAt: Instant?
        get() = open.getLong("alarm-at", 0L).takeIf { it > 0 }?.let(Instant::ofEpochMilli)
        set(value) = open.edit().putLong("alarm-at", value?.toEpochMilli() ?: 0L).save()

    /** Until when, by duty id. */
    var snoozed: Map<Long, Instant>
        get() = open.getString("snoozed", null).orEmpty().split(',').mapNotNull { entry ->
            val (id, until) = entry.split('=').map { it.toLongOrNull() }.takeIf { it.size == 2 } ?: return@mapNotNull null
            if (id == null || until == null) null else id to Instant.ofEpochMilli(until)
        }.toMap()
        set(value) = open.put("snoozed", value.entries.joinToString(",") { "${it.key}=${it.value.toEpochMilli()}" }.ifEmpty { null })

    /** Everything of the connection. How early and how to ring, and the language, stay. */
    fun disconnect() {
        secret?.edit()?.remove("key")?.save()
        open.edit().remove("on").remove("list").remove("snoozed").save()
    }

    private fun SharedPreferences?.put(name: String, value: String?) {
        this?.edit()?.apply { if (value == null) remove(name) else putString(name, value) }?.save()
    }

    /** Written before we go on: the phone may be switched off right after. */
    private fun SharedPreferences.Editor.save() {
        commit()
    }
}
