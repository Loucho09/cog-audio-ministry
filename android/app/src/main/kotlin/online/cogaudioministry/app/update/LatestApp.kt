package online.cogaudioministry.app.update

import org.json.JSONException
import org.json.JSONObject

/**
 * The site's answer to /api/app/version-check for this phone's version: [mustUpdate] when it is below the minimum (or below the latest while
 * the admin requires the latest). [name], [message] and [downloadUrl] are left out when they are not plain enough to show or open.
 */
class LatestApp private constructor(val mustUpdate: Boolean, val name: String?, val message: String?, val downloadUrl: String?, val json: String) {
    companion object {
        /** Null when this is not the site's answer. */
        fun from(json: String): LatestApp? = try {
            val answer = JSONObject(json)
            val status = answer.optString("status")
            if (status !in STATUSES) {
                null
            } else {
                LatestApp(
                    status == "force",
                    answer.text("latest_version_name")?.takeIf { isPlainName(it) },
                    answer.text("message")?.take(240),
                    answer.text("download_url")?.takeIf { isDownload(it) },
                    json,
                )
            }
        } catch (_: JSONException) {
            null
        }

        /** Only a plain https address: the button opens it in the phone's browser. */
        fun isDownload(url: String): Boolean = url.length <= 500 && url.startsWith("https://") && url.none { it.isWhitespace() }

        /** Like "0.5": shown on the screen, so nothing else. */
        fun isPlainName(name: String): Boolean = NAME.matches(name)

        private val STATUSES = setOf("force", "optional", "up_to_date")

        private val NAME = Regex("[0-9A-Za-z.\\-]{1,20}")

        private fun JSONObject.text(name: String): String? = if (isNull(name)) null else optString(name).takeIf { it.isNotBlank() }
    }
}
