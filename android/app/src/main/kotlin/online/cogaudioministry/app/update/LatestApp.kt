package online.cogaudioministry.app.update

import online.cogaudioministry.app.duty.isNewer
import org.json.JSONException
import org.json.JSONObject

/** The newest app members can download, as GET /app/version says. [version]: its versionCode, 0 when there is none. */
class LatestApp private constructor(val version: Long, val name: String?, val downloadUrl: String?, val json: String) {
    /** True when this phone's own version is older, so it must update before it opens the site. */
    fun isNeededBy(own: Long): Boolean = isNewer(version, own)

    companion object {
        /** Null when this is not the site's answer. A bad name or address is left out; the version alone decides. */
        fun from(json: String): LatestApp? = try {
            val answer = JSONObject(json)
            val version = answer.optLong("version", -1)
            if (!answer.has("version") || version < 0) {
                null
            } else {
                LatestApp(
                    version,
                    answer.text("name")?.takeIf { isPlainName(it) },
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

        private val NAME = Regex("[0-9A-Za-z.\\-]{1,20}")

        private fun JSONObject.text(name: String): String? = if (isNull(name)) null else optString(name).takeIf { it.isNotEmpty() }
    }
}
