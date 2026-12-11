package online.cogaudioministry.app.duty

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class NewVersionTest {
    @Test
    fun `only a higher number is newer`() {
        assertTrue(isNewer(latest = 4, own = 3))
        assertFalse(isNewer(latest = 3, own = 3))
        assertFalse(isNewer(latest = 2, own = 3))
        assertFalse(isNewer(latest = 0, own = 3))
        assertFalse(isNewer(latest = -1, own = 3))
    }
}
