package online.cogaudioministry.app.duty

import org.junit.After
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test
import java.time.Instant
import java.time.OffsetDateTime
import java.util.TimeZone

class AlarmTimesTest {
    private val phoneZone = TimeZone.getDefault()

    @After
    fun resetZone() = TimeZone.setDefault(phoneZone)

    /** Philippine time, as the site writes it. */
    private fun at(time: String): Instant = OffsetDateTime.parse("2026-12-${time.replace(' ', 'T')}:00+08:00").toInstant()

    private fun duty(id: Long, time: String, name: String = "Sound") = Duty.from(
        id,
        "2026-12-${time.replace(' ', 'T')}:00+08:00",
        "2026-12-${time.replace(' ', 'T')}:00+08:00",
        "Sunday Service",
        name,
        "COG Dasmariñas",
    )!!

    private val sunday = duty(1, "13 05:30")

    @Test
    fun `rings two hours, one hour or half an hour before the start`() {
        val now = at("12 20:00")

        assertEquals(at("13 03:30"), AlarmTimes(listOf(sunday), Early.DEFAULT).next(now)?.at)
        assertEquals(at("13 04:30"), AlarmTimes(listOf(sunday), Early.ONE_HOUR).next(now)?.at)
        assertEquals(at("13 05:00"), AlarmTimes(listOf(sunday), Early.HALF_HOUR).next(now)?.at)
    }

    @Test
    fun `no duties means no alarm`() {
        assertNull(AlarmTimes(emptyList(), Early.DEFAULT).next(at("12 20:00")))
    }

    @Test
    fun `the soonest of several comes first, then the next`() {
        val times = AlarmTimes(listOf(duty(2, "16 19:00"), sunday), Early.DEFAULT)

        assertEquals(listOf(sunday), times.next(at("12 20:00"))?.duties)
        assertEquals(at("16 17:00"), times.next(at("13 03:30"))?.at)
        assertNull(times.next(at("16 17:00")))
    }

    @Test
    fun `a duty learned of too late does not ring at once`() {
        val times = AlarmTimes(listOf(sunday), Early.DEFAULT)

        assertNull(times.next(at("13 03:31")))
        assertEquals(emptyList<Duty>(), times.due(at("13 04:00"), at("13 04:00")))
    }

    @Test
    fun `picking a shorter time later on still rings`() {
        val now = at("13 04:00")

        assertNull(AlarmTimes(listOf(sunday), Early.DEFAULT).next(now))
        assertEquals(at("13 04:30"), AlarmTimes(listOf(sunday), Early.ONE_HOUR).next(now)?.at)
    }

    @Test
    fun `the same start rings once and shows both`() {
        val camera = duty(2, "13 05:30", "Camera")
        val times = AlarmTimes(listOf(sunday, camera), Early.DEFAULT)
        val ring = times.next(at("12 20:00"))!!

        assertEquals(listOf(sunday, camera), ring.duties)
        assertEquals(listOf(sunday, camera), times.due(ring.at, ring.at))
        assertNull(times.next(ring.at))
    }

    @Test
    fun `the same start written in another offset is the same start`() {
        val utc = Duty.from(2, "2026-12-12T21:30:00Z", null, "Sunday Service", "Camera", "")!!

        assertEquals(2, AlarmTimes(listOf(sunday, utc), Early.DEFAULT).next(at("12 20:00"))?.duties?.size)
    }

    @Test
    fun `rings at the same moment whatever time zone the phone is in`() {
        for (zone in listOf("Asia/Manila", "Asia/Tokyo", "America/Los_Angeles", "UTC")) {
            TimeZone.setDefault(TimeZone.getTimeZone(zone))

            assertEquals(Instant.parse("2026-12-12T19:30:00Z"), AlarmTimes(listOf(duty(1, "13 05:30")), Early.DEFAULT).next(at("12 20:00"))?.at)
        }
    }

    @Test
    fun `a moved, added or removed duty changes the next alarm`() {
        val now = at("12 20:00")

        assertEquals(at("13 06:00"), AlarmTimes(listOf(duty(1, "13 08:00")), Early.DEFAULT).next(now)?.at)
        assertEquals(at("13 01:00"), AlarmTimes(listOf(sunday, duty(2, "13 03:00")), Early.DEFAULT).next(now)?.at)
        assertEquals(at("16 17:00"), AlarmTimes(listOf(duty(2, "16 19:00")), Early.DEFAULT).next(now)?.at)
    }

    @Test
    fun `alarms that came due close together are all there`() {
        val later = duty(2, "13 05:31")
        val times = AlarmTimes(listOf(sunday, later), Early.DEFAULT)

        assertEquals(listOf(sunday), times.due(at("13 03:30"), at("13 03:30")))
        assertEquals(listOf(sunday, later), times.due(at("13 03:30"), at("13 03:31")))
        assertEquals(at("13 03:31"), times.next(at("13 03:30"))?.at)
    }

    @Test
    fun `an alarm that goes off a moment early still rings`() {
        assertEquals(listOf(sunday), AlarmTimes(listOf(sunday), Early.DEFAULT).due(at("13 03:30"), at("13 03:30").minusMillis(40)))
    }

    @Test
    fun `an alarm missed while the phone was off still counts until the start`() {
        val times = AlarmTimes(listOf(sunday), Early.DEFAULT)

        assertTrue(times.missed(at("13 03:30"), at("13 03:45")))
        assertTrue(times.missed(at("13 03:30"), at("13 05:29")))
        assertFalse(times.missed(at("13 03:30"), at("13 05:30")))
        assertFalse(times.missed(at("13 03:30"), at("13 03:29")))
        // Gone, or moved to later, in the meantime.
        assertFalse(AlarmTimes(emptyList(), Early.DEFAULT).missed(at("13 03:30"), at("13 03:45")))
        assertFalse(AlarmTimes(listOf(duty(1, "13 08:00")), Early.DEFAULT).missed(at("13 03:30"), at("13 03:45")))
    }

    @Test
    fun `nothing rings for a service that started long ago`() {
        assertEquals(emptyList<Duty>(), AlarmTimes(listOf(sunday), Early.DEFAULT).due(at("13 03:30"), at("13 09:00")))
    }

    @Test
    fun `snooze rings again in ten minutes, and only what was ringing`() {
        val evening = duty(2, "13 19:30")
        val now = at("13 03:32")
        val snoozed = AlarmTimes(listOf(sunday, evening), Early.DEFAULT).snooze(listOf(sunday), now)
        val times = AlarmTimes(listOf(sunday, evening), Early.DEFAULT, snoozed)

        assertEquals(Ring(at("13 03:42"), listOf(sunday)), times.next(now))
        assertEquals(listOf(sunday), times.due(at("13 03:42"), at("13 03:42")))
        assertEquals(at("13 17:30"), times.next(at("13 03:42"))?.at)
    }

    @Test
    fun `snooze never goes past the start`() {
        assertEquals(at("13 05:30"), AlarmTimes.snoozeUntil(sunday, at("13 05:25")))
        assertNull(AlarmTimes.snoozeUntil(sunday, at("13 05:30")))
        assertEquals(emptyMap<Long, Instant>(), AlarmTimes(listOf(sunday), Early.DEFAULT).snooze(listOf(sunday), at("13 05:31")))
    }

    @Test
    fun `a second snooze keeps the first`() {
        val other = duty(2, "13 05:35")
        val first = AlarmTimes(listOf(sunday, other), Early.DEFAULT).snooze(listOf(sunday), at("13 03:31"))
        val both = AlarmTimes(listOf(sunday, other), Early.DEFAULT, first).snooze(listOf(other), at("13 03:36"))

        assertEquals(mapOf(1L to at("13 03:41"), 2L to at("13 03:46")), both)
    }

    @Test
    fun `a snoozed duty that is gone, or now starts sooner, does not ring late`() {
        val snoozed = mapOf(1L to at("13 03:42"))

        assertNull(AlarmTimes(emptyList(), Early.DEFAULT, snoozed).next(at("13 03:33")))
        assertNull(AlarmTimes(listOf(duty(1, "13 03:40")), Early.DEFAULT, snoozed).next(at("13 03:33")))
    }

    @Test
    fun `a duty that is gone stays quiet`() {
        assertEquals(emptyList<Duty>(), AlarmTimes(emptyList(), Early.DEFAULT).stillOn(listOf(sunday), at("13 03:30")))
        assertEquals(emptyList<Duty>(), AlarmTimes(listOf(duty(2, "16 19:00")), Early.DEFAULT).stillOn(listOf(sunday), at("13 03:30")))
    }

    @Test
    fun `one of two duties gone rings for the other`() {
        val camera = duty(2, "13 05:30", "Camera")

        assertEquals(listOf(camera), AlarmTimes(listOf(camera), Early.DEFAULT).stillOn(listOf(sunday, camera), at("13 03:30")))
    }

    @Test
    fun `another duty at the same start rings with the new words`() {
        val swapped = duty(9, "13 05:30", "Lights")

        assertEquals(listOf(swapped), AlarmTimes(listOf(swapped), Early.DEFAULT).stillOn(listOf(sunday), at("13 03:30")))
    }

    @Test
    fun `a duty moved later is quiet now and rings then`() {
        val moved = AlarmTimes(listOf(duty(1, "13 08:00")), Early.DEFAULT)

        assertEquals(emptyList<Duty>(), moved.stillOn(listOf(sunday), at("13 03:30")))
        assertEquals(at("13 06:00"), moved.next(at("13 03:30"))?.at)
    }

    @Test
    fun `a duty moved closer rings now with its new time`() {
        val moved = duty(1, "13 04:30")

        assertEquals(listOf(moved), AlarmTimes(listOf(moved), Early.DEFAULT).stillOn(listOf(sunday), at("13 03:30")))
    }

    @Test
    fun `a snoozed ring at the start is not silenced because the site left it out`() {
        assertEquals(listOf(sunday), AlarmTimes(emptyList(), Early.DEFAULT).stillOn(listOf(sunday), at("13 05:30")))
    }

    @Test
    fun `only looks 30 days ahead`() {
        val far = Duty.from(5, "2027-01-20T05:30:00+08:00", null, "Sunday Service", "Sound", "")!!

        assertNull(AlarmTimes(listOf(far), Early.DEFAULT).next(at("12 20:00")))
        assertNotNull(AlarmTimes(listOf(far), Early.DEFAULT).next(at("25 20:00")))
    }

    @Test
    fun `bad entries are left out, missing words are not`() {
        assertNull(Duty.from(null, "2026-12-13T05:30:00+08:00", null, "a", "b", "c"))
        assertNull(Duty.from(1, null, null, "a", "b", "c"))
        assertNull(Duty.from(1, "soon", null, "a", "b", "c"))
        assertNull(Duty.from(1, "2026-12-13T05:30:00", null, "a", "b", "c"))
        assertNull(Duty.from(1, "-999999999-01-01T00:00:00+08:00", null, "a", "b", "c"))
        assertNull(Duty.from(1, "+999999999-01-01T00:00:00+08:00", null, "a", "b", "c"))

        val bare = Duty.from(1, "2026-12-13T05:30:00+08:00", "soon", null, null, null)!!
        assertEquals(at("13 03:30"), AlarmTimes(listOf(bare), Early.DEFAULT).next(at("12 20:00"))?.at)
        assertNull(bare.arriveAt)
    }

    @Test
    fun `the same duty twice in the list counts once`() {
        assertEquals(1, AlarmTimes(listOf(sunday, sunday.copy(place = "x")), Early.DEFAULT).next(at("12 20:00"))?.duties?.size)
    }
}
