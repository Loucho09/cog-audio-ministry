import Foundation

/// What the site says about this phone's duties.
enum DutiesAnswer {
    case duties(DutyList)
    /// The site does not know this phone (any more).
    case notConnected
    /// Offline, busy or broken: keep what we have and ask again later.
    case noAnswer
}

/// The site's addresses, and the only class that talks to the site's app routes (routes/app.php). Never logs: codes and keys go through here.
final class Site {
    static let host = "cogaudioministry.online"
    static let origin = "https://cogaudioministry.online"
    static let start = URL(string: "\(origin)/login")!
    /// "Get the COG Audio app" page, for a newer version.
    static let appPage = URL(string: "\(origin)/app")!
    /// Settings > Church arrival alerts, where the member turns them on.
    static let arrivalPage = URL(string: "\(origin)/settings#arrival")!

    /// From App\Exceptions\UnknownAlarmPhone on the site. The same in every language.
    private static let notConnected = "This phone is not connected."
    private static let timeout: TimeInterval = 15
    private static let maxBytes = 256 * 1024

    private let session: URLSession

    init() {
        let config = URLSessionConfiguration.ephemeral
        config.timeoutIntervalForRequest = Site.timeout
        config.timeoutIntervalForResource = Site.timeout + 5
        config.requestCachePolicy = .reloadIgnoringLocalCacheData
        config.urlCache = nil
        config.httpCookieStorage = nil
        config.httpShouldSetCookies = false
        session = URLSession(configuration: config, delegate: NoRedirects(), delegateQueue: nil)
    }

    /// Where the signed-in member says yes to this phone.
    static func connectPage(challenge: String) -> URL? {
        URL(string: "\(origin)/alarm/connect?challenge=\(challenge)")
    }

    /// POST /app/pair: trades the code for this phone's key. Nil when the site refused or did not answer.
    func pair(code: String, verifier: String) async -> String? {
        guard let body = try? JSONSerialization.data(withJSONObject: ["code": code, "verifier": verifier]),
              let answer = await ask("POST", "/app/pair", body: body), answer.status == 200,
              let json = (try? JSONSerialization.jsonObject(with: answer.body)) as? [String: Any],
              let key = json["key"] as? String, Pairing.isKey(key) else { return nil }
        return key
    }

    /// GET /app/duties with the phone's key.
    func duties(key: String) async -> DutiesAnswer {
        guard let answer = await ask("GET", "/app/duties", key: key) else { return .noAnswer }

        switch answer.status {
        case 200:
            guard let text = String(data: answer.body, encoding: .utf8), let list = DutyList.from(text) else { return .noAnswer }
            return .duties(list)
        case 401:
            // Only our own words count: a wifi login page can say 401 too, and that must not turn the alarm off.
            let json = (try? JSONSerialization.jsonObject(with: answer.body)) as? [String: Any]
            return (json?["message"] as? String) == Site.notConnected ? .notConnected : .noAnswer
        default:
            return .noAnswer
        }
    }

    /// GET /app/arrival-areas: the churches to watch. Nil when there was no good answer.
    func arrivalAreas(key: String) async -> ArrivalAreas? {
        guard let answer = await ask("GET", "/app/arrival-areas", key: key), answer.status == 200 else { return nil }
        return ArrivalAreas.from(answer.body)
    }

    /// POST /app/arrivals: the phone arrived at a church. The site says whether to show a welcome (it stops repeats).
    func arrived(key: String, church: Int) async -> ArrivalWelcome? {
        guard let body = try? JSONSerialization.data(withJSONObject: ["church": church]),
              let answer = await ask("POST", "/app/arrivals", key: key, body: body, timeout: 8), answer.status == 200 else { return nil }
        return ArrivalWelcome.from(answer.body, origin: Site.origin)
    }

    /// DELETE /app/phone: the site forgets this key. Nothing to do when it does not answer; the phone forgot the key already.
    func disconnect(key: String) async {
        _ = await ask("DELETE", "/app/phone", key: key)
    }

    private struct Answer {
        let status: Int
        let body: Data
    }

    private func ask(_ method: String, _ path: String, key: String? = nil, body: Data? = nil, timeout: TimeInterval = Site.timeout) async -> Answer? {
        guard let url = URL(string: Site.origin + path) else { return nil }

        var request = URLRequest(url: url, cachePolicy: .reloadIgnoringLocalCacheData, timeoutInterval: timeout)
        request.httpMethod = method
        request.setValue("application/json", forHTTPHeaderField: "Accept")
        if let key = key {
            request.setValue("Bearer \(key)", forHTTPHeaderField: "Authorization")
        }
        if let body = body {
            request.httpBody = body
            request.setValue("application/json", forHTTPHeaderField: "Content-Type")
        }

        do {
            let (data, response) = try await session.data(for: request)
            guard let http = response as? HTTPURLResponse, data.count <= Site.maxBytes else { return nil }
            return Answer(status: http.statusCode, body: data)
        } catch {
            return nil
        }
    }
}

/// The app routes never redirect; a redirect means someone else answered (a wifi login page). Do not follow it.
private final class NoRedirects: NSObject, URLSessionTaskDelegate {
    func urlSession(
        _ session: URLSession,
        task: URLSessionTask,
        willPerformHTTPRedirection response: HTTPURLResponse,
        newRequest request: URLRequest
    ) async -> URLRequest? {
        nil
    }
}
