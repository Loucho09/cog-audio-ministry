package online.cogaudioministry.app.alarm

import online.cogaudioministry.app.duty.Duty
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class CallTest {
    private fun duty(id: Long, duty: String, start: String = "05:30", service: String = "Sunday Service", place: String = "COG Dasmariñas", arrive: String? = "05:00") =
        Duty.from(id, "2026-12-13T$start:00+08:00", arrive?.let { "2026-12-13T$it:00+08:00" }, service, duty, place)!!

    @Test
    fun `two duties in one service show its name once`() {
        val call = listOf(duty(1, "Sound"), duty(2, "Slides")).byService().single()

        assertEquals("Sunday Service", call.service)
        assertEquals(listOf("Sound", "Slides"), call.duties)
        assertEquals(5, call.arriveAt?.hour)
    }

    @Test
    fun `another service, start or place is its own call, in order`() {
        val calls = listOf(duty(1, "Sound"), duty(2, "Slides", service = "Youth"), duty(3, "Sound", start = "07:30"), duty(4, "Lights", place = "COG Trece")).byService()

        assertEquals(listOf("Sound", "Slides", "Sound", "Lights"), calls.map { it.duties.single() })
    }

    @Test
    fun `the earliest arrival counts, and missing words leave nothing behind`() {
        val call = listOf(duty(1, "Sound", arrive = null), duty(2, "Sound", arrive = "04:45"), duty(3, "", arrive = "05:00")).byService().single()

        assertEquals(listOf("Sound"), call.duties)
        assertEquals(45, call.arriveAt?.minute)
        assertNull(listOf(duty(1, "Sound", arrive = null)).byService().single().arriveAt)
        assertTrue(emptyList<Duty>().byService().isEmpty())
    }

    @Test
    fun `a long place is cut at a word`() {
        val long = listOf(duty(1, "Sound", place = "Marilag Subdivision, Aguinaldo Hwy, Dasmariñas, 4114 Cavite")).byService().single()

        assertEquals("Marilag Subdivision, Aguinaldo Hwy…", long.shortPlace)
        assertEquals("COG Dasmariñas", listOf(duty(1, "Sound")).byService().single().shortPlace)
    }
}
