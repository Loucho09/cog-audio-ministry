package online.cogaudioministry.app.arrival

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import com.google.android.gms.location.Geofence
import com.google.android.gms.location.GeofenceStatusCodes
import com.google.android.gms.location.GeofencingEvent
import kotlin.concurrent.thread

/** Android says the phone walked into a church area. Asks the site once per church; the site decides whether to welcome. */
class ArrivalReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        val event = GeofencingEvent.fromIntent(intent) ?: return
        val arrivals = Arrivals.of(context)
        if (event.hasError()) {
            if (event.errorCode == GeofenceStatusCodes.GEOFENCE_NOT_AVAILABLE) arrivals.forgetWatching()
            return
        }
        if (event.geofenceTransition != Geofence.GEOFENCE_TRANSITION_ENTER) return
        val churches = event.triggeringGeofences.orEmpty().mapNotNull { Arrivals.churchOf(it.requestId) }.distinct()
        if (churches.isEmpty()) return

        val done = goAsync()
        thread(name = "arrival") {
            try {
                churches.forEach { arrivals.arrived(it) }
            } catch (_: Exception) {
            } finally {
                done.finish()
            }
        }
    }
}
