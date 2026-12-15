package online.cogaudioministry.app.arrival

import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class ArrivalTest {
    private val origin = "https://cogaudioministry.online"

    @Test
    fun anAreaNeedsAChurchAPinAndOneOfTheTwoDistances() {
        assertEquals(Area(3, 14.33, 120.94, 50f), Area.of(3, 14.33, 120.94, 50))
        assertNull(Area.of(0, 14.33, 120.94, 50))
        assertNull(Area.of(3, 91.0, 120.94, 50))
        assertNull(Area.of(3, 14.33, Double.NaN, 100))
        assertNull(Area.of(3, 14.33, 120.94, 75))
    }

    @Test
    fun theSameAreasGiveTheSameSummaryInAnyOrder() {
        val one = Area(1, 14.0, 120.0, 100f)
        val two = Area(2, 14.5, 121.0, 50f)
        assertEquals(Area.summary(listOf(one, two)), Area.summary(listOf(two, one)))
        assertTrue(Area.summary(listOf(one)) != Area.summary(listOf(one.copy(radius = 50f))))
    }

    @Test
    fun aWelcomeNeedsATitleAndKeepsOnlySafeLinks() {
        assertNull(Welcome.of("  ", "Hi", null, origin))
        assertEquals(Welcome("Welcome", "Glad you came.", "$origin/schedule"), Welcome.of(" Welcome ", "Glad you came.", "$origin/schedule", origin))
        assertNull(Welcome.of("Welcome", null, "javascript:alert(1)", origin)!!.link)
        assertNull(Welcome.of("Welcome", null, "http://example.org", origin)!!.link)
        assertEquals("https://example.org/a", Welcome.of("Welcome", null, "https://example.org/a", origin)!!.link)
        assertEquals(80, Welcome.of("x".repeat(200), null, null, origin)!!.title.length)
    }

    @Test
    fun onlyOurOwnAreaIdsAreChurches() {
        assertEquals(12L, Arrivals.churchOf("church-12"))
        assertNull(Arrivals.churchOf("church-x"))
        assertNull(Arrivals.churchOf("12"))
        assertFalse(Welcome.isSafeLink("https://a b", origin))
    }
}
