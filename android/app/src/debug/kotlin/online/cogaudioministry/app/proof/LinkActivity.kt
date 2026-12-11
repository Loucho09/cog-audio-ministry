package online.cogaudioministry.app.proof

import android.app.Activity
import android.os.Bundle
import android.widget.TextView

/** Debug builds only: shows that a link on the site can open a screen of this app. */
class LinkActivity : Activity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(
            TextView(this).apply {
                textSize = 22f
                fitsSystemWindows = true
                setPadding(48, 48, 48, 48)
                text = "The site opened this screen.\ncode = ${intent?.data?.getQueryParameter("code")}"
            },
        )
    }
}
