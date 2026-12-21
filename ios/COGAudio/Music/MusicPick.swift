import Foundation

/// "From my Music" on the mixer page (brain/Features/mixer-song-sources.md): the rules, Foundation only, so the unit tests compile this
/// file by itself (ios/project.yml). The page asks through the `cogMusic` message handler; the app answers by calling
/// `window.cogMusicPicked({url, name})` or `window.cogMusicPicked({error})`, and the page fetches the song from a `cogsong://` address
/// that only this app serves. The song never leaves the iPhone.
enum MusicPick {
    static let handlerName = "cogMusic"
    static let scheme = "cogsong"
    private static let host = "song"

    enum Choice: Equatable {
        case ok(URL)
        case locked
    }

    /// Apple Music (DRM) songs and songs that are only in the cloud have no file this app may read: those are "locked".
    static func choice(assetURL: URL?, isProtected: Bool) -> Choice {
        guard let url = assetURL, !isProtected else { return .locked }
        return .ok(url)
    }

    /// Only our own site's pages may ask (same rule as SiteView.Coordinator.isOurs).
    static func mayAsk(from page: URL?, siteHost: String) -> Bool {
        page?.scheme == "https" && page?.host == siteHost
    }

    /// A new temporary file name: <UUID>.m4a.
    static func newFileName() -> String {
        "\(UUID().uuidString).m4a"
    }

    /// The address the page fetches: cogsong://song/<UUID>.m4a.
    static func pageURL(forFile name: String) -> URL? {
        isOurFileName(name) ? URL(string: "\(scheme)://\(host)/\(name)") : nil
    }

    /// The temporary file a cogsong:// address names, or nil. Only names this app made (<UUID>.m4a): nothing else is ever read.
    static func fileName(from url: URL) -> String? {
        guard url.scheme == scheme, url.host == host, url.pathComponents.count == 2 else { return nil }
        let name = url.lastPathComponent
        return isOurFileName(name) ? name : nil
    }

    static func isOurFileName(_ name: String) -> Bool {
        name.hasSuffix(".m4a") && UUID(uuidString: String(name.dropLast(4))) != nil
    }

    /// The name the page shows ("Amazing Grace.m4a"), without characters a file name cannot hold.
    static func displayName(title: String?) -> String {
        let clean = (title ?? "").components(separatedBy: CharacterSet(charactersIn: "/\\:\n\r")).joined(separator: " ")
            .trimmingCharacters(in: .whitespaces)
        return "\(clean.isEmpty ? "Song" : clean).m4a"
    }

    /// The JavaScript that hands the answer to the page. The answer is JSON, so a song title can never break out of it.
    static func answerScript(_ answer: [String: String]) -> String {
        let json = (try? JSONSerialization.data(withJSONObject: answer, options: [.sortedKeys]))
            .flatMap { String(data: $0, encoding: .utf8) } ?? #"{"error":"failed"}"#
        return "window.cogMusicPicked && window.cogMusicPicked(\(json));"
    }
}
