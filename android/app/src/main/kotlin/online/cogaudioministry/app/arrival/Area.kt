package online.cogaudioministry.app.arrival

/** One church the phone watches: its map pin and how close counts as arrived (50 or 100 meters, set by the church on the site). */
data class Area(val church: Long, val latitude: Double, val longitude: Double, val radius: Float) {
    companion object {
        /** Android watches at most 100 areas per app. */
        const val MOST = 90

        /** Null for anything the site would never send. */
        fun of(church: Long, latitude: Double, longitude: Double, radius: Int): Area? = when {
            church <= 0 -> null
            latitude.isNaN() || latitude < -90 || latitude > 90 -> null
            longitude.isNaN() || longitude < -180 || longitude > 180 -> null
            radius != 50 && radius != 100 -> null
            else -> Area(church, latitude, longitude, radius.toFloat())
        }

        /** The same text for the same areas, so they are only set again when something changed. */
        fun summary(areas: List<Area>): String = areas.sortedBy { it.church }.joinToString(";") { "${it.church},${it.latitude},${it.longitude},${it.radius}" }
    }
}

/** What the phone shows when the site says "welcome". [link]: a page to open on tap, or null for the app. */
data class Welcome(val title: String, val message: String, val link: String?) {
    companion object {
        /** Null when there is nothing to show. Long texts are cut; a link is only kept when it is the site's own page or https. */
        fun of(title: String?, message: String?, link: String?, origin: String): Welcome? {
            val heading = title?.trim()?.take(80).orEmpty()
            if (heading.isEmpty()) return null
            return Welcome(heading, message?.trim()?.take(240).orEmpty(), link?.trim()?.takeIf { isSafeLink(it, origin) })
        }

        fun isSafeLink(link: String, origin: String): Boolean =
            link.length <= 255 && (link.startsWith("$origin/") || link.startsWith("https://")) && link.none { it.isWhitespace() }
    }
}
