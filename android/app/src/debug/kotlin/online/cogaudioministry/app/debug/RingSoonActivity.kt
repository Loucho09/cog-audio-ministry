package online.cogaudioministry.app.debug

import android.app.Activity
import android.os.Bundle
import android.widget.Toast
import online.cogaudioministry.app.duty.AlarmTimes
import online.cogaudioministry.app.duty.DutyAlarm
import online.cogaudioministry.app.duty.Early
import online.cogaudioministry.app.duty.PhoneStore
import java.time.Duration
import java.time.Instant

/** Debug builds only: rings for the next duty in 15 seconds instead of hours, all the way as the real one. */
class RingSoonActivity : Activity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        val alarm = DutyAlarm.of(this)
        val store = PhoneStore(this)
        val next = AlarmTimes(store.list?.duties.orEmpty(), Early.HALF_HOUR).next(Instant.now())
        if (alarm.isOn && next != null) {
            val at = Instant.now() + Duration.ofSeconds(15)
            store.snoozed = next.duties.associate { it.id to at }
            alarm.rearm()
        }
        Toast.makeText(this, if (alarm.isOn && next != null) "Rings in 15 seconds" else "No duty to ring for", Toast.LENGTH_LONG).show()
        finish()
    }
}
