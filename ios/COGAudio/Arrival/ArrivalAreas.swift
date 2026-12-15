import Foundation

/// One church the phone watches: its map pin and how close counts as arrived (50 or 100 meters, set by the church on the site).
struct ArrivalArea: Equatable {
    /// iOS watches at most 20 areas per app; a few stay free.
    static let most = 18

    let church: Int
    let latitude: Double
    let longitude: Double
    let radius: Double

    /// Nil for anything the site would never send.
    static func of(church: Int, latitude: Double, longitude: Double, radius: Int) -> ArrivalArea? {
        guard church > 0,
              latitude.isFinite, (-90...90).contains(latitude),
              longitude.isFinite, (-180...180).contains(longitude),
              radius == 50 || radius == 100 else { return nil }
        return ArrivalArea(church: church, latitude: latitude, longitude: longitude, radius: Double(radius))
    }

    /// The region name iOS keeps for this church.
    var identifier: String { "church-\(church)" }

    /// The church id from a region name, nil for regions that are not ours.
    static func church(of identifier: String) -> Int? {
        guard identifier.hasPrefix("church-"), let id = Int(identifier.dropFirst("church-".count)), id > 0 else { return nil }
        return id
    }

    /// The same text for the same areas, so they are only set again when something changed.
    static func summary(_ areas: [ArrivalArea]) -> String {
        areas.sorted { $0.church < $1.church }.map { "\($0.church),\($0.latitude),\($0.longitude),\(Int($0.radius))" }.joined(separator: ";")
    }

    /// The areas back from `summary`. Parts that do not read as an area are skipped.
    static func from(summary: String) -> [ArrivalArea] {
        summary.split(separator: ";").compactMap { part in
            let bits = part.split(separator: ",").map(String.init)
            guard bits.count == 4, let church = Int(bits[0]), let latitude = Double(bits[1]),
                  let longitude = Double(bits[2]), let radius = Int(bits[3]) else { return nil }
            return ArrivalArea.of(church: church, latitude: latitude, longitude: longitude, radius: radius)
        }
    }
}

/// The site's answer to GET /app/arrival-areas.
struct ArrivalAreas: Equatable {
    /// The member turned arrival alerts on in Settings on the site.
    let on: Bool
    let areas: [ArrivalArea]

    /// Nil when the text is not the site's answer. Bad areas are skipped; at most `ArrivalArea.most` are kept.
    static func from(_ data: Data) -> ArrivalAreas? {
        guard let json = (try? JSONSerialization.jsonObject(with: data)) as? [String: Any], let on = json["on"] as? Bool else { return nil }
        let list = (json["areas"] as? [[String: Any]]) ?? []
        let areas = list.compactMap { item -> ArrivalArea? in
            guard let id = (item["id"] as? NSNumber)?.intValue,
                  let latitude = (item["latitude"] as? NSNumber)?.doubleValue,
                  let longitude = (item["longitude"] as? NSNumber)?.doubleValue,
                  let radius = (item["radius"] as? NSNumber)?.intValue else { return nil }
            return ArrivalArea.of(church: id, latitude: latitude, longitude: longitude, radius: radius)
        }
        return ArrivalAreas(on: on, areas: on ? Array(areas.prefix(ArrivalArea.most)) : [])
    }
}

/// What the phone shows when the site says "welcome". `link`: a page to open on tap, or nil for the app.
struct ArrivalWelcome: Equatable {
    let title: String
    let message: String
    let link: URL?

    /// Nil when there is nothing to show. Long texts are cut; a link is only kept when it is the site's own page or https.
    static func from(_ data: Data, origin: String) -> ArrivalWelcome? {
        guard let json = (try? JSONSerialization.jsonObject(with: data)) as? [String: Any], json["show"] as? Bool == true else { return nil }
        let title = String(((json["title"] as? String) ?? "").trimmingCharacters(in: .whitespacesAndNewlines).prefix(80))
        guard !title.isEmpty else { return nil }
        let message = String(((json["message"] as? String) ?? "").trimmingCharacters(in: .whitespacesAndNewlines).prefix(240))
        let link = ((json["link"] as? String) ?? "").trimmingCharacters(in: .whitespacesAndNewlines)
        return ArrivalWelcome(title: title, message: message, link: isSafeLink(link, origin: origin) ? URL(string: link) : nil)
    }

    static func isSafeLink(_ link: String, origin: String) -> Bool {
        link.count <= 255 && (link.hasPrefix("\(origin)/") || link.hasPrefix("https://"))
            && !link.contains(where: { $0.isWhitespace }) && URL(string: link) != nil
    }
}
