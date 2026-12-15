package online.cogaudioministry.app.duty

import org.json.JSONArray
import org.json.JSONException
import org.json.JSONObject
import java.io.ByteArrayOutputStream
import java.io.IOException
import java.io.InputStream
import java.net.HttpURLConnection
import java.net.URL

/** A member's duties as the site gives them. [latestVersion]: newest versionCode of this app, 0 when unknown. [json]: the
 * same answer as text, to keep on the phone. */
class DutyList private constructor(val tagalog: Boolean, val duties: List<Duty>, val latestVersion: Long, val json: String) {
    companion object {
        /** Null when this is not the answer of the site. A few bad duties are left out; only bad ones means the answer is broken. */
        fun from(json: String): DutyList? = try {
            val answer = JSONObject(json)
            val rows: JSONArray = answer.getJSONArray("duties")
            val duties = (0 until rows.length()).mapNotNull { rows.optJSONObject(it) }.mapNotNull {
                Duty.from(
                    id = if (it.has("id")) it.optLong("id", -1).takeIf { id -> id > 0 } else null,
                    startsAt = it.text("starts_at"),
                    arriveAt = it.text("arrive_at"),
                    service = it.text("service"),
                    duty = it.text("duty"),
                    place = it.text("place"),
                )
            }

            if (rows.length() > 0 && duties.isEmpty()) null else DutyList(answer.text("language") == "tl", duties, answer.optLong("latest_version", 0), json)
        } catch (_: JSONException) {
            null
        }

        private fun JSONObject.text(name: String): String? = if (isNull(name)) null else optString(name)
    }
}

/** What the site says about this phone's duties. */
sealed interface DutiesAnswer {
    class Duties(val list: DutyList) : DutiesAnswer

    /** The site does not know this phone (any more). */
    data object NotConnected : DutiesAnswer

    /** Offline, busy or broken: keep what we have and ask again later. */
    data object NoAnswer : DutiesAnswer
}

/** The only class that talks to the site. Blocks, so never call it from the main thread. Never logs: codes and keys go through here. */
class Site(private val origin: String) {
    /** Where the signed-in member says yes to this phone. */
    fun connectPage(challenge: String): String = "$origin/alarm/connect?challenge=$challenge"

    /** Where the member downloads a newer version of this app. */
    val downloadPage: String get() = "$origin/settings#duty-alarm"

    /** Where the member turns church arrival alerts on. */
    val arrivalPage: String get() = "$origin/settings#arrival"

    /** Trades the code for this phone's key. Null when the site refused or did not answer. */
    fun pair(code: String, verifier: String): String? {
        val answer = ask("POST", "/app/pair", body = JSONObject().put("code", code).put("verifier", verifier).toString())
        if (answer?.status != HttpURLConnection.HTTP_OK) return null

        return try {
            JSONObject(answer.body).getString("key").takeIf { KEY.matches(it) }
        } catch (_: JSONException) {
            null
        }
    }

    fun duties(key: String, timeoutMillis: Int = TIMEOUT_MILLIS): DutiesAnswer {
        val answer = ask("GET", "/app/duties", key, timeoutMillis = timeoutMillis)

        return when (answer?.status) {
            HttpURLConnection.HTTP_OK -> DutyList.from(answer.body)?.let { DutiesAnswer.Duties(it) } ?: DutiesAnswer.NoAnswer
            // Only our own words count: a wifi login page or a filter can say 401 too, and that must not turn the alarm off.
            HttpURLConnection.HTTP_UNAUTHORIZED -> if (saysNotConnected(answer.body)) DutiesAnswer.NotConnected else DutiesAnswer.NoAnswer
            else -> DutiesAnswer.NoAnswer
        }
    }

    private fun saysNotConnected(body: String): Boolean = try {
        JSONObject(body).optString("message") == NOT_CONNECTED
    } catch (_: JSONException) {
        false
    }

    /** Church arrival alerts: which churches to watch, as the site's JSON. Null without a good answer. */
    fun arrivalAreas(key: String): String? = ask("GET", "/app/arrival-areas", key)?.takeIf { it.status == HttpURLConnection.HTTP_OK }?.body

    /** Church arrival alerts: the phone arrived at [church]. The site's JSON says whether to show a welcome. */
    fun arrived(key: String, church: Long, timeoutMillis: Int): String? =
        ask("POST", "/app/arrivals", key, body = JSONObject().put("church", church).toString(), timeoutMillis = timeoutMillis)
            ?.takeIf { it.status == HttpURLConnection.HTTP_OK }?.body

    /** Must this version of the app update? The site's JSON. Needs no key. Null without a good answer. */
    fun versionCheck(version: Long, timeoutMillis: Int): String? =
        ask("GET", "/api/app/version-check?platform=android&version=$version", timeoutMillis = timeoutMillis)?.takeIf { it.status == HttpURLConnection.HTTP_OK }?.body

    /** Tells the site to forget this key. Nothing to do when it does not answer: the phone has forgotten the key already. */
    fun disconnect(key: String) {
        ask("DELETE", "/app/phone", key)
    }

    private class Answer(val status: Int, val body: String)

    private fun ask(method: String, path: String, key: String? = null, body: String? = null, timeoutMillis: Int = TIMEOUT_MILLIS): Answer? {
        val connection = URL(origin + path).openConnection() as HttpURLConnection
        try {
            connection.requestMethod = method
            connection.instanceFollowRedirects = false
            connection.useCaches = false
            connection.connectTimeout = timeoutMillis
            connection.readTimeout = timeoutMillis
            connection.setRequestProperty("Accept", "application/json")
            if (key != null) connection.setRequestProperty("Authorization", "Bearer $key")
            if (body != null) {
                connection.doOutput = true
                connection.setRequestProperty("Content-Type", "application/json")
                connection.outputStream.use { it.write(body.toByteArray()) }
            }

            val status = connection.responseCode

            val stream = when (status) {
                HttpURLConnection.HTTP_OK -> connection.inputStream
                HttpURLConnection.HTTP_UNAUTHORIZED -> connection.errorStream
                else -> null
            }

            return Answer(status, stream?.let { read(it, timeoutMillis) }.orEmpty())
        } catch (_: Exception) {
            // Not only IOException: a phone that lets people block the internet for one app throws a SecurityException.
            return null
        } finally {
            connection.disconnect()
        }
    }

    /** The timeouts of the connection are per piece. This one is for the whole answer, so a trickle cannot hold us. */
    private fun read(answer: InputStream, timeoutMillis: Int): String {
        val until = System.nanoTime() + timeoutMillis * 1_000_000L
        val whole = ByteArrayOutputStream()
        val piece = ByteArray(8 * 1024)
        answer.use { stream ->
            while (true) {
                val size = stream.read(piece)
                if (size < 0) return whole.toString("UTF-8")
                whole.write(piece, 0, size)
                if (whole.size() > MAX_BYTES || System.nanoTime() > until) throw IOException("Answer too long")
            }
        }
    }

    companion object {
        private const val TIMEOUT_MILLIS = 15_000
        private const val MAX_BYTES = 256 * 1024
        // From App\Exceptions\UnknownAlarmPhone on the site. The same in every language.
        private const val NOT_CONNECTED = "This phone is not connected."
        private val KEY = Regex("[A-Za-z0-9]{64}")
    }
}
