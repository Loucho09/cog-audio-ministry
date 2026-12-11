package online.cogaudioministry.app

import android.content.Context
import android.content.res.Configuration
import androidx.annotation.StringRes
import online.cogaudioministry.app.alarm.Call
import online.cogaudioministry.app.alarm.Ringing
import online.cogaudioministry.app.alarm.byService
import online.cogaudioministry.app.duty.DutyAlarm
import online.cogaudioministry.app.duty.Ring
import java.time.ZoneId
import java.time.ZonedDateTime
import java.time.format.DateTimeFormatter
import java.time.temporal.TemporalAccessor
import java.util.Locale

/** What rings, in words, most important first. Empty when there is nothing to say. [shortPlace]: the same place, cut when it is long. */
data class Line(
    val time: String = "",
    val service: String,
    val duty: String = "",
    val arrive: String = "",
    val place: String = "",
    val shortPlace: String = "",
) {
    /** "5:30 AM Sunday Service" */
    val title: String get() = listOf(time, service).filter { it.isNotEmpty() }.joinToString(" ")

    /** "Duty: Sound · Arrive by 5:00 AM" */
    val detail: String get() = listOf(duty, arrive).filter { it.isNotEmpty() }.joinToString(" · ")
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
        is Ringing.Duties -> ringing.duties.byService().map(::line)
        Ringing.Test -> listOf(Line(service = text(R.string.ringing_test), duty = text(R.string.ringing_test_detail)))
    }

    /** Start and arrival in the site's time (Philippine time), as the member knows them. */
    private fun line(call: Call) = Line(
        time = time(call.startsAt),
        service = call.service,
        duty = if (call.duties.isEmpty()) "" else text(R.string.ringing_duty, call.duties.joinToString(", ")),
        arrive = call.arriveAt?.let { text(R.string.ringing_arrive, time(it)) }.orEmpty(),
        place = call.place,
        shortPlace = call.shortPlace,
    )

    private fun time(at: TemporalAccessor) = format("h:mm\u00A0a", at)

    private fun format(pattern: String, at: TemporalAccessor) = DateTimeFormatter.ofPattern(pattern, locale).format(at)

    private fun Context.inLanguage(tag: String): Context =
        createConfigurationContext(Configuration(resources.configuration).apply { setLocale(Locale.forLanguageTag(tag)) })
}
