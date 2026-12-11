package online.cogaudioministry.app

import android.content.Context
import android.content.res.Configuration
import androidx.annotation.StringRes
import online.cogaudioministry.app.alarm.Ringing
import online.cogaudioministry.app.duty.Duty
import online.cogaudioministry.app.duty.DutyAlarm
import online.cogaudioministry.app.duty.Ring
import java.time.ZoneId
import java.time.ZonedDateTime
import java.time.format.DateTimeFormatter
import java.time.temporal.TemporalAccessor
import java.util.Locale

/** One duty in words: "5:30 AM Sunday Service", and under it the duty with its place, and when to arrive. */
data class Line(val title: String, val details: List<String>) {
    val detail: String get() = details.joinToString(" ")
}

/** The app's texts in the member's language: the one of the site, or the phone's until the site told us. */
class Words(base: Context) {
    val context: Context = when (DutyAlarm.of(base).tagalog) {
        true -> base.inLanguage("fil")
        false -> base.inLanguage("en")
        null -> base
    }

    private val locale: Locale =
        context.resources.configuration.locales[0].takeIf { it.language == "fil" || it.language == "tl" } ?: Locale.ENGLISH

    fun text(@StringRes id: Int, vararg values: Any): String = context.getString(id, *values)

    /** When the phone rings, on the phone's own clock. */
    fun time(ring: Ring): String = format("EEE, MMM d, h:mm\u00A0a", ZonedDateTime.ofInstant(ring.at, ZoneId.systemDefault()))

    fun lines(ringing: Ringing): List<Line> = when (ringing) {
        is Ringing.Duties -> ringing.duties.map(::line)
        Ringing.Test -> listOf(Line(text(R.string.ringing_test), listOf(text(R.string.ringing_test_detail))))
    }

    /** Start and arrival in the site's time (Philippine time), as the member knows them. */
    private fun line(duty: Duty) = Line(
        title = "${time(duty.startsAt)} ${duty.service}".trim(),
        details = listOfNotNull(
            listOf(duty.duty, duty.place).filter { it.isNotEmpty() }.joinToString(", ").ifEmpty { null }?.let { text(R.string.ringing_duty, it) },
            duty.arriveAt?.let { text(R.string.ringing_arrive, time(it)) },
        ),
    )

    private fun time(at: TemporalAccessor) = format("h:mm\u00A0a", at)

    private fun format(pattern: String, at: TemporalAccessor) = DateTimeFormatter.ofPattern(pattern, locale).format(at)

    private fun Context.inLanguage(tag: String): Context =
        createConfigurationContext(Configuration(resources.configuration).apply { setLocale(Locale.forLanguageTag(tag)) })
}
