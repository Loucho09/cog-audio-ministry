package online.cogaudioministry.app.update

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class LatestAppTest {
    @Test
    fun `only a plain https address is a download`() {
        assertTrue(LatestApp.isDownload("https://example.org/cog-audio-5.apk"))
        assertFalse(LatestApp.isDownload("http://example.org/cog-audio-5.apk"))
        assertFalse(LatestApp.isDownload("javascript:alert(1)"))
        assertFalse(LatestApp.isDownload("https://example.org/a b.apk"))
        assertFalse(LatestApp.isDownload("https://example.org/" + "a".repeat(500)))
    }

    @Test
    fun `only a short plain version name is shown`() {
        assertTrue(LatestApp.isPlainName("0.5"))
        assertTrue(LatestApp.isPlainName("1.0-beta"))
        assertFalse(LatestApp.isPlainName(""))
        assertFalse(LatestApp.isPlainName("<b>0.5</b>"))
        assertFalse(LatestApp.isPlainName("0.5".repeat(10)))
    }
}
