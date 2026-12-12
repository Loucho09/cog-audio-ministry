import Foundation
import SwiftUI
#if canImport(AlarmKit)
import AlarmKit
#endif

/// The phone's alarms, through Apple's AlarmKit (iOS 26 and later). Below iOS 26 it does nothing and `isSupported` is false.
/// Rings on silent and on the lock screen with a Stop button. No Snooze yet (see ios/README.md).
@MainActor
final class PhoneAlarm {
    enum Result {
        case set
        case refused
        case unsupported
        case failed
    }

    /// Most alarms set at once; 30 days of duties stay well under this.
    private static let most = 60

    private let store: PhoneStore

    init(store: PhoneStore) {
        self.store = store
    }

    nonisolated static var isSupported: Bool {
        #if canImport(AlarmKit)
        if #available(iOS 26.0, *) {
            return true
        }
        #endif
        return false
    }

    /// Cancels the alarms set before and sets one per ring. Does nothing when the rings did not change.
    func replace(with rings: [Ring], fallbackTitle: String) async -> Result {
        let wanted = Array(rings.prefix(PhoneAlarm.most))
        let summary = wanted.map { "\(Int($0.at.timeIntervalSince1970))|\($0.title)" }.joined(separator: "\n")
        if summary == (store.alarmsSet ?? "") && wanted.isEmpty == store.alarmIds.isEmpty {
            return .set
        }

        await cancelAll()
        if wanted.isEmpty {
            return .set
        }

        #if canImport(AlarmKit)
        if #available(iOS 26.0, *) {
            guard await Kit.allowed() else { return .refused }

            var ids: [UUID] = []
            var failed = false
            for ring in wanted {
                let title = ring.title.isEmpty ? fallbackTitle : ring.title
                if let id = await Kit.schedule(at: ring.at, title: title) {
                    ids.append(id)
                } else {
                    failed = true
                }
            }
            store.alarmIds = ids
            store.alarmsSet = failed ? nil : summary
            return failed ? .failed : .set
        }
        #endif
        return .unsupported
    }

    func cancelAll() async {
        let ids = store.alarmIds
        store.alarmIds = []
        store.alarmsSet = nil

        #if canImport(AlarmKit)
        if #available(iOS 26.0, *) {
            for id in ids {
                await Kit.cancel(id)
            }
        }
        #endif
    }

    /// One alarm in `seconds`, not kept with the duty alarms.
    func test(in seconds: TimeInterval, title: String) async -> Result {
        #if canImport(AlarmKit)
        if #available(iOS 26.0, *) {
            guard await Kit.allowed() else { return .refused }
            return await Kit.schedule(at: Date().addingTimeInterval(seconds), title: title) == nil ? .failed : .set
        }
        #endif
        return .unsupported
    }
}

#if canImport(AlarmKit)
/// The AlarmKit calls, in the same shapes as the slice 1 proof that ran on GitHub's Mac.
@available(iOS 26.0, *)
@MainActor
private enum Kit {
    static let tint = Color(red: 0.008, green: 0.518, blue: 0.780)

    /// Asks once; later calls answer at once with the member's choice.
    static func allowed() async -> Bool {
        do {
            let state = try await AlarmManager.shared.requestAuthorization()
            return state == .authorized
        } catch {
            return false
        }
    }

    static func schedule(at date: Date, title: String) async -> UUID? {
        let alert = AlarmPresentation.Alert(
            // Interpolation keeps the text as it is (no lookup in the strings files).
            title: "\(title)",
            stopButton: AlarmButton(text: "Stop", textColor: .white, systemImageName: "stop.circle")
        )
        let attributes = AlarmAttributes<DutyAlarmData>(
            presentation: AlarmPresentation(alert: alert),
            tintColor: tint
        )
        let config = AlarmManager.AlarmConfiguration<DutyAlarmData>.alarm(
            schedule: .fixed(date),
            attributes: attributes
        )
        let id = UUID()
        do {
            _ = try await AlarmManager.shared.schedule(id: id, configuration: config)
            return id
        } catch {
            return nil
        }
    }

    static func cancel(_ id: UUID) async {
        // An alarm that already rang is gone; that error does not matter.
        try? await AlarmManager.shared.cancel(id: id)
    }
}

@available(iOS 26.0, *)
struct DutyAlarmData: AlarmMetadata {}
#endif
