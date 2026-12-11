package online.cogaudioministry.app.alarm

import online.cogaudioministry.app.duty.Duty
import java.time.OffsetDateTime

/** One service to be at, with everything the member does there. [duties] can be empty when the site sent no words. */
data class Call(val startsAt: OffsetDateTime, val arriveAt: OffsetDateTime?, val service: String, val duties: List<String>, val place: String) {
    /** For where there is little room: whole words, and "…" when something is left out. */
    val shortPlace: String
        get() = if (place.length <= SHORT) place else place.take(SHORT).substringBeforeLast(' ').trimEnd(',', ' ') + "…"

    private companion object {
        const val SHORT = 40
    }
}

/** Two duties in one service are one call, so its name and time show once. Keeps the order. */
fun List<Duty>.byService(): List<Call> = groupBy { Triple(it.start, it.service, it.place) }.values.map { same ->
    Call(
        startsAt = same.first().startsAt,
        arriveAt = same.mapNotNull { it.arriveAt }.minByOrNull { it.toInstant() },
        service = same.first().service,
        duties = same.map { it.duty }.filter { it.isNotEmpty() }.distinct(),
        place = same.first().place,
    )
}
