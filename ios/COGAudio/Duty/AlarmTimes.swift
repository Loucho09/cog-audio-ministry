import Foundation

// Time rules of the duty alarm. Only Foundation here: the unit tests (COGAudioTests) compile this file on its own.

/// How long before the start the phone rings.
enum Early: Int, CaseIterable {
    case twoHours = 120
    case oneHour = 60
    case halfHour = 30

    static let standard: Early = .twoHours

    var seconds: TimeInterval { TimeInterval(rawValue * 60) }
}

/// How a duty rings: the full alarm (the default, as before), or a short message pop-up that follows the phone's sound settings.
enum RingStyle: String, CaseIterable {
    case alarm
    case message

    static let standard: RingStyle = .alarm
}

/// One duty as the site gives it (GET /app/duties). Never a person's name.
struct Duty: Equatable {
    let id: Int64
    let start: Date
    let arrive: Date?
    let service: String
    let duty: String
    let place: String

    /// Nil without a usable id or start: such a duty cannot ring. Missing words do not matter.
    static func from(_ row: [String: Any]) -> Duty? {
        guard let id = (row["id"] as? NSNumber)?.int64Value, id > 0,
              let start = time(row["starts_at"]) else { return nil }

        return Duty(
            id: id,
            start: start,
            arrive: time(row["arrive_at"]),
            service: text(row["service"]),
            duty: text(row["duty"]),
            place: text(row["place"])
        )
    }

    private static func text(_ value: Any?) -> String {
        ((value as? String) ?? "").trimmingCharacters(in: .whitespacesAndNewlines)
    }

    /// The site writes Philippine time with its offset, e.g. 2026-12-13T19:00:00+08:00.
    private static func time(_ value: Any?) -> Date? {
        guard let text = value as? String else { return nil }
        let formatter = ISO8601DateFormatter()
        formatter.formatOptions = [.withInternetDateTime]
        guard let date = formatter.date(from: text) else { return nil }
        let year = Calendar(identifier: .gregorian).component(.year, from: date)
        return (2000...2999).contains(year) ? date : nil
    }
}

/// The site's answer to GET /app/duties. `json` is the same answer as text, to keep on the phone.
struct DutyList {
    let duties: [Duty]
    /// Newest iPhone app version on the site (CFBundleVersion). 0 = unknown.
    let latestVersion: Int
    let json: String

    /// Nil when this is not the site's answer. A few bad duties are left out; only bad ones means the answer is broken.
    static func from(_ json: String) -> DutyList? {
        guard let data = json.data(using: .utf8),
              let answer = (try? JSONSerialization.jsonObject(with: data)) as? [String: Any],
              let rows = answer["duties"] as? [Any] else { return nil }

        let duties = rows.compactMap { row -> Duty? in
            guard let fields = row as? [String: Any] else { return nil }
            return Duty.from(fields)
        }
        if !rows.isEmpty && duties.isEmpty { return nil }

        let latest = (answer["latest_ios_version"] as? NSNumber)?.intValue ?? 0
        return DutyList(duties: duties, latestVersion: latest, json: json)
    }
}

/// One moment the phone rings, and for which duties (same start = one ring).
struct Ring: Equatable {
    let at: Date
    let duties: [Duty]

    /// What the lock screen shows: service and duty, never a name. Empty when the site gave no words.
    var title: String {
        duties
            .map { [$0.service, $0.duty].filter { !$0.isEmpty }.joined(separator: " - ") }
            .filter { !$0.isEmpty }
            .joined(separator: ", ")
    }
}

/// Decides when the phone rings. Every duty rings `early` before its start; duties with the same start share one ring;
/// a moment that has passed never rings; only duties starting within the next 30 days.
struct AlarmTimes {
    static let daysAhead = 30

    let duties: [Duty]
    let early: Early

    init(duties: [Duty], early: Early) {
        var seen = Set<Int64>()
        self.duties = duties.filter { seen.insert($0.id).inserted }
        self.early = early
    }

    /// Every ring later than `now`, soonest first.
    func rings(after now: Date) -> [Ring] {
        let until = now.addingTimeInterval(TimeInterval(AlarmTimes.daysAhead * 86_400))
        let byStart = Dictionary(grouping: duties.filter { $0.start <= until }, by: { $0.start })

        return byStart
            .map { start, group in
                Ring(at: start.addingTimeInterval(-early.seconds), duties: group.sorted { $0.id < $1.id })
            }
            .filter { $0.at > now }
            .sorted { $0.at < $1.at }
    }

    func next(after now: Date) -> Ring? {
        rings(after: now).first
    }
}
