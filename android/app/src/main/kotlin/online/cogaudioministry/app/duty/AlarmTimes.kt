package online.cogaudioministry.app.duty

import java.time.Duration
import java.time.Instant

/** How long before the start the phone rings. */
enum class Early(val minutes: Long) {
    TWO_HOURS(120),
    ONE_HOUR(60),
    HALF_HOUR(30),
    ;

    companion object {
        val DEFAULT = TWO_HOURS
    }
}

/** How a duty rings: the full alarm (the default, as before), or a short message pop-up that follows the phone's sound settings. */
enum class RingStyle {
    ALARM,
    MESSAGE,
    ;

    companion object {
        val DEFAULT = ALARM
    }
}

/** One moment the phone rings, and for what. */
data class Ring(val at: Instant, val duties: List<Duty>)

/**
 * Decides when the phone rings. The only place with time rules, and without anything from Android.
 *
 * Every duty rings [early] before its start, and once more when it was snoozed. Duties with the same start share one ring. A moment that has
 * passed never comes back, so a duty the phone hears about too late does not ring at once.
 *
 * @param snoozed until when, by duty id
 */
class AlarmTimes(
    duties: List<Duty>,
    private val early: Early,
    private val snoozed: Map<Long, Instant> = emptyMap(),
) {
    private val duties = duties.distinctBy { it.id }.sortedBy { it.start }

    /** The next ring later than [after]. */
    fun next(after: Instant): Ring? {
        val rings = rings().filter { (at, duty) -> at > after && duty.start <= after + AHEAD }
        val first = rings.minOfOrNull { it.first } ?: return null

        return Ring(first, rings.filter { it.first == first }.map { it.second }.distinct())
    }

    /** What to ring for now, when the alarm of [from] goes off. Also what came due in the meantime, so close alarms do not lose one. */
    fun due(from: Instant, now: Instant): List<Duty> = rings()
        .filter { (at, duty) -> at >= from && at <= maxOf(from, now) && duty.start > now - AROUND_START }
        .map { it.second }
        .distinct()

    /** The alarm of [at] never went off: the phone was off, or its clock was wrong. Is there still a duty ahead to ring for? */
    fun missed(at: Instant, now: Instant): Boolean = at <= now && due(at, now).any { it.start > now }

    /**
     * What is left of [due], now that this is the newest list of the site. Uses the words of the new list.
     * A duty that moved to a later time stays quiet and rings then. One that moved closer missed its own moment, so it rings now.
     */
    fun stillOn(due: List<Duty>, now: Instant): List<Duty> {
        val listed = duties.filter { duty ->
            due.any { it.start == duty.start } || (due.any { it.id == duty.id } && ringOf(duty) <= now && duty.start > now)
        }
        // The site leaves out what has started, and its clock is not exactly the phone's.
        val starting = due.filter { old -> old.start <= now + AROUND_START && duties.none { it.id == old.id } }

        return (listed + starting).distinctBy { it.id }
    }

    /** The snoozed list after tapping Snooze for [ringing]. Past ones go. */
    fun snooze(ringing: List<Duty>, now: Instant): Map<Long, Instant> =
        snoozed.filterValues { it > now } + ringing.mapNotNull { duty -> snoozeUntil(duty, now)?.let { duty.id to it } }

    private fun rings(): List<Pair<Instant, Duty>> = duties.flatMap { duty ->
        listOfNotNull(ringOf(duty), snoozed[duty.id]?.takeIf { it <= duty.start }).map { it to duty }
    }

    private fun ringOf(duty: Duty): Instant = duty.start - Duration.ofMinutes(early.minutes)

    companion object {
        private val AHEAD = Duration.ofDays(30)
        private val SNOOZE = Duration.ofMinutes(10)
        private val AROUND_START = Duration.ofMinutes(5)

        /** In 10 minutes, or at the start when that is sooner. Null once it has started: nothing left to snooze. */
        fun snoozeUntil(duty: Duty, now: Instant): Instant? =
            if (duty.start > now) minOf(now + SNOOZE, duty.start) else null
    }
}
