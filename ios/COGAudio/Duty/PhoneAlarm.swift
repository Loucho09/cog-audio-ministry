import Foundation
import SwiftUI
import UserNotifications
#if canImport(AlarmKit)
import AlarmKit
#endif

/// The phone's alarms, through Apple's AlarmKit (iOS 26 and later). Below iOS 26 it does nothing and `isSupported` is false.
/// Rings on silent and on the lock screen with a Stop button. No Snooze yet (see ios/README.md).
/// With the message style (PhoneStore.style) it sets a plain notification per ring instead: a pop-up with the notification sound once,
/// which follows silent mode and Focus.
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
        let style = store.style
        // The alarm style keeps the summary it always had, so phones that never pick Message see no change at all.
        let summary = (style == .message ? "message\n" : "") + wanted.map { "\(Int($0.at.timeIntervalSince1970))|\($0.title)" }.joined(separator: "\n")
        if summary == (store.alarmsSet ?? "") && wanted.isEmpty == store.alarmIds.isEmpty {
            return .set
        }

        await cancelAll()
        if wanted.isEmpty {
            return .set
        }

        if style == .message {
            guard await Messages.allowed() else { return .refused }
            store.messagesSet = true
            var failed = false
            for (index, ring) in wanted.enumerated() {
                let title = ring.title.isEmpty ? fallbackTitle : ring.title
                if !(await Messages.schedule(at: ring.at, title: title, id: Messages.prefix + String(index))) {
                    failed = true
                }
            }
            store.alarmsSet = failed ? nil : summary
            return failed ? .failed : .set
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
        // Only phones that used the message style touch notifications here.
        if store.messagesSet {
            await Messages.cancelAll()
            store.messagesSet = false
        }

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
        if store.style == .message {
            guard await Messages.allowed() else { return .refused }
            store.messagesSet = true
            return await Messages.schedule(at: Date().addingTimeInterval(seconds), title: title, id: Messages.prefix + "test") ? .set : .failed
        }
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

/// The message style: plain local notifications, one per ring. Works on every iOS version; ids start with `prefix`.
private enum Messages {
    static let prefix = "duty-message-"

    /// Asks once; later calls answer at once with the member's choice.
    static func allowed() async -> Bool {
        (try? await UNUserNotificationCenter.current().requestAuthorization(options: [.alert, .sound])) ?? false
    }

    static func schedule(at date: Date, title: String, id: String) async -> Bool {
        // Set here, not at launch, so the alarm style never involves notifications.
        await MainActor.run { UNUserNotificationCenter.current().delegate = MessageShower.shared }
        let content = UNMutableNotificationContent()
        content.title = title
        content.sound = .default
        let parts = Calendar.current.dateComponents([.year, .month, .day, .hour, .minute, .second], from: date)
        let request = UNNotificationRequest(identifier: id, content: content, trigger: UNCalendarNotificationTrigger(dateMatching: parts, repeats: false))
        do {
            try await UNUserNotificationCenter.current().add(request)
            return true
        } catch {
            return false
        }
    }

    static func cancelAll() async {
        let center = UNUserNotificationCenter.current()
        let ids = await center.pendingNotificationRequests().map(\.identifier).filter { $0.hasPrefix(prefix) }
        center.removePendingNotificationRequests(withIdentifiers: ids)
    }
}

/// Shows a duty message or a church welcome as a banner with its sound also while the app is open (iOS hides it otherwise),
/// for example the test. A tap on a church welcome with a page opens that page.
final class MessageShower: NSObject, UNUserNotificationCenterDelegate {
    static let shared = MessageShower()
    /// A church welcome's page (Arrivals), in the notification's userInfo.
    static let arrivalLinkKey = "arrival-link"

    func userNotificationCenter(
        _ center: UNUserNotificationCenter,
        willPresent notification: UNNotification,
        withCompletionHandler completionHandler: @escaping (UNNotificationPresentationOptions) -> Void
    ) {
        completionHandler([.banner, .list, .sound])
    }

    func userNotificationCenter(
        _ center: UNUserNotificationCenter,
        didReceive response: UNNotificationResponse,
        withCompletionHandler completionHandler: @escaping () -> Void
    ) {
        if let text = response.notification.request.content.userInfo[MessageShower.arrivalLinkKey] as? String, let url = URL(string: text) {
            Task { @MainActor in
                Arrivals.shared.linkToOpen = url
            }
        }
        completionHandler()
    }
}
