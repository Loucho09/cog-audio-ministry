package online.cogaudioministry.app.duty

import org.junit.Assert.assertEquals
import org.junit.Test

class RingStyleTest {
    @Test
    fun `phones that never picked keep the full alarm`() {
        assertEquals(RingStyle.ALARM, RingStyle.DEFAULT)
    }

    @Test
    fun `the saved names stay the same`() {
        // PhoneStore saves the name; renaming one would quietly turn a member's choice back to the default.
        assertEquals(listOf("ALARM", "MESSAGE"), RingStyle.entries.map { it.name })
    }
}
