package online.cogaudioministry.app.duty

import java.time.Instant
import java.time.OffsetDateTime
import java.time.format.DateTimeParseException

/** One duty, with the times as the site wrote them (Philippine time), whatever time zone the phone is in. */
data class Duty(
    val id: Long,
    val startsAt: OffsetDateTime,
    val arriveAt: OffsetDateTime?,
    val service: String,
    val duty: String,
    val place: String,
) {
    val start: Instant get() = startsAt.toInstant()

    companion object {
        /** Null when there is no usable id or start: such a duty cannot ring. Missing words do not matter, it still rings. */
        fun from(id: Long?, startsAt: String?, arriveAt: String?, service: String?, duty: String?, place: String?): Duty? {
            return Duty(
                id = id ?: return null,
                startsAt = time(startsAt) ?: return null,
                arriveAt = time(arriveAt),
                service = service.orEmpty().trim(),
                duty = duty.orEmpty().trim(),
                place = place.orEmpty().trim(),
            )
        }

        private fun time(text: String?): OffsetDateTime? = try {
            text?.let(OffsetDateTime::parse)?.takeIf { it.year in 2000..2999 }
        } catch (_: DateTimeParseException) {
            null
        }
    }
}
