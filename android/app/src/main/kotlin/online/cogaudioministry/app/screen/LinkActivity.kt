package online.cogaudioministry.app.screen

import android.app.Activity
import android.content.Intent
import android.os.Bundle
import online.cogaudioministry.app.duty.DutyAlarm

/**
 * The only way in for links: `cogaudio://alarm` and `cogaudio://connect?code=…` from the site, and holding the app icon. Any app or website can
 * call it, so it hands over nothing but a code, which is useless without the secret this phone is waiting with. Shows nothing itself.
 */
class LinkActivity : Activity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        val link = intent.data
        if (savedInstanceState == null && link?.isHierarchical == true && link.scheme == "cogaudio" && link.host == "connect") {
            DutyAlarm.of(this).finishConnecting(link.getQueryParameter("code"))
        }
        startActivity(Intent(this, AlarmActivity::class.java).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK))
        finish()
    }
}
