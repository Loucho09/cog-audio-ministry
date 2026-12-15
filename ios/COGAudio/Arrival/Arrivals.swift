import CoreLocation
import UIKit
import UserNotifications

/// Where church arrival alerts stand on this phone, for the alarm screen.
enum ArrivalStep: Equatable {
    /// Turned off in Settings on the site (the standard), or not known yet.
    case siteOff
    case needLocation
    /// Location only while the app is open: it must be "Always" to work while the app is closed.
    case needAlways
    /// Location was refused, or "Always" was asked once already: only the iPhone's Settings can change it now.
    case locationInSettings
    case needNotifications
    case notificationsInSettings
    /// Allowed; the phone starts watching once it has the churches from the site.
    case waiting
    case on
    /// This iPhone cannot watch places.
    case unavailable
}

/// Church arrival alerts: the phone watches the churches' pins (iOS region monitoring) and, on arrival, asks the site whether to
/// show a welcome. The phone's location never leaves the phone; the site only hears which church, once per arrival.
///
/// Off until the member turns it on in Settings on the site, and it uses the duty alarm's connection (its key).
/// Nothing here touches location until the site says the member wants it.
@MainActor
final class Arrivals: NSObject, ObservableObject {
    static let shared = Arrivals()

    @Published private(set) var step: ArrivalStep = .siteOff
    /// A welcome's page the member tapped. RootView opens it and sets it back to nil.
    @Published var linkToOpen: URL?

    private let store = PhoneStore()
    private let site = Site()
    private let defaults = UserDefaults.standard
    private var location: CLLocationManager?

    private static let wantedKey = "arrival.wanted"
    private static let watchingKey = "arrival.watching"
    private static let siteOnKey = "arrival.site-on"
    private static let askedAlwaysKey = "arrival.asked-always"

    /// At launch. iOS starts the app in the background on an arrival: the delegate must be there to hear it.
    static func wake() {
        guard UserDefaults.standard.string(forKey: watchingKey) != nil else { return }
        _ = shared.manager
        UNUserNotificationCenter.current().delegate = MessageShower.shared
    }

    /// Asks the site which churches to watch and watches them. Quiet when the alarm is off.
    func refresh() async {
        guard let key = store.key else {
            stop()
            return
        }
        if let answer = await site.arrivalAreas(key: key) {
            // Turned off while the site was thinking.
            guard store.key == key else { return }
            defaults.set(answer.on, forKey: Arrivals.siteOnKey)
            defaults.set(ArrivalArea.summary(answer.areas), forKey: Arrivals.wantedKey)
        }
        watch()
        await updateStep()
    }

    /// The duty alarm was turned off or disconnected: stop watching and forget the churches.
    func stop() {
        defaults.removeObject(forKey: Arrivals.siteOnKey)
        defaults.removeObject(forKey: Arrivals.wantedKey)
        if defaults.string(forKey: Arrivals.watchingKey) != nil {
            setRegions([])
        }
        step = .siteOff
    }

    /// The alarm screen's button for the current step.
    func allow(openSettings: (URL) -> Void) {
        switch step {
        case .needLocation:
            manager.requestWhenInUseAuthorization()
        case .needAlways:
            defaults.set(true, forKey: Arrivals.askedAlwaysKey)
            manager.requestAlwaysAuthorization()
        case .needNotifications:
            Task {
                _ = try? await UNUserNotificationCenter.current().requestAuthorization(options: [.alert, .sound])
                watch()
                await updateStep()
            }
        case .locationInSettings, .notificationsInSettings:
            if let settings = URL(string: UIApplication.openSettingsURLString) {
                openSettings(settings)
            }
        case .siteOff, .waiting, .on, .unavailable:
            break
        }
    }

    // MARK: - Inside

    private var manager: CLLocationManager {
        if let location = location { return location }
        let made = CLLocationManager()
        made.delegate = self
        location = made
        return made
    }

    private var siteOn: Bool { defaults.bool(forKey: Arrivals.siteOnKey) }

    private var wanted: [ArrivalArea] { ArrivalArea.from(summary: defaults.string(forKey: Arrivals.wantedKey) ?? "") }

    /// Watches the wanted churches when everything is allowed, else nothing. Only sets them again when they changed.
    private func watch() {
        let areas = siteOn && manager.authorizationStatus == .authorizedAlways ? wanted : []
        let summary = ArrivalArea.summary(areas)
        if areas.isEmpty {
            if defaults.string(forKey: Arrivals.watchingKey) != nil {
                setRegions([])
            }
        } else if summary != defaults.string(forKey: Arrivals.watchingKey) || ourRegions.count != areas.count {
            setRegions(areas)
        }
    }

    private var ourRegions: [CLRegion] {
        manager.monitoredRegions.filter { ArrivalArea.church(of: $0.identifier) != nil }
    }

    private func setRegions(_ areas: [ArrivalArea]) {
        for region in ourRegions {
            manager.stopMonitoring(for: region)
        }
        guard !areas.isEmpty, CLLocationManager.isMonitoringAvailable(for: CLCircularRegion.self) else {
            defaults.removeObject(forKey: Arrivals.watchingKey)
            return
        }
        for area in areas {
            let region = CLCircularRegion(
                center: CLLocationCoordinate2D(latitude: area.latitude, longitude: area.longitude),
                radius: min(area.radius, manager.maximumRegionMonitoringDistance),
                identifier: area.identifier
            )
            region.notifyOnEntry = true
            region.notifyOnExit = false
            manager.startMonitoring(for: region)
        }
        defaults.set(ArrivalArea.summary(areas), forKey: Arrivals.watchingKey)
        UNUserNotificationCenter.current().delegate = MessageShower.shared
    }

    private func updateStep() async {
        guard store.key != nil, siteOn else {
            step = .siteOff
            return
        }
        guard CLLocationManager.isMonitoringAvailable(for: CLCircularRegion.self) else {
            step = .unavailable
            return
        }
        switch manager.authorizationStatus {
        case .notDetermined:
            step = .needLocation
            return
        case .restricted, .denied:
            step = .locationInSettings
            return
        case .authorizedWhenInUse:
            step = defaults.bool(forKey: Arrivals.askedAlwaysKey) ? .locationInSettings : .needAlways
            return
        case .authorizedAlways:
            break
        @unknown default:
            step = .locationInSettings
            return
        }
        switch await UNUserNotificationCenter.current().notificationSettings().authorizationStatus {
        case .notDetermined:
            step = .needNotifications
        case .denied:
            step = .notificationsInSettings
        default:
            step = wanted.isEmpty || defaults.string(forKey: Arrivals.watchingKey) == nil ? .waiting : .on
        }
    }

    /// iOS said the phone entered a church's area, maybe with the app closed: ask the site, then show its welcome.
    private func arrived(at church: Int) {
        guard let key = store.key, siteOn else { return }
        let app = UIApplication.shared
        let work = BackgroundWork()
        work.id = app.beginBackgroundTask(withName: "church-arrival") {
            work.end(app)
        }
        Task { @MainActor in
            if let welcome = await site.arrived(key: key, church: church) {
                await show(welcome, church: church)
            }
            work.end(app)
        }
    }

    private func show(_ welcome: ArrivalWelcome, church: Int) async {
        let center = UNUserNotificationCenter.current()
        let status = await center.notificationSettings().authorizationStatus
        guard status == .authorized || status == .provisional || status == .ephemeral else { return }
        center.delegate = MessageShower.shared
        let content = UNMutableNotificationContent()
        content.title = welcome.title
        content.body = welcome.message
        content.sound = .default
        if let link = welcome.link {
            content.userInfo = [MessageShower.arrivalLinkKey: link.absoluteString]
        }
        try? await center.add(UNNotificationRequest(identifier: "arrival-\(church)", content: content, trigger: nil))
    }
}

extension Arrivals: CLLocationManagerDelegate {
    nonisolated func locationManagerDidChangeAuthorization(_ manager: CLLocationManager) {
        Task { @MainActor in
            self.watch()
            await self.updateStep()
        }
    }

    nonisolated func locationManager(_ manager: CLLocationManager, didEnterRegion region: CLRegion) {
        guard let church = ArrivalArea.church(of: region.identifier) else { return }
        Task { @MainActor in
            self.arrived(at: church)
        }
    }

    /// A church could not be watched (too many, or iOS refused): try again at the next refresh.
    nonisolated func locationManager(_ manager: CLLocationManager, monitoringDidFailFor region: CLRegion?, withError error: Error) {
        Task { @MainActor in
            self.defaults.removeObject(forKey: Arrivals.watchingKey)
        }
    }
}

/// Keeps the app awake for the site's answer after an arrival, and lets go once.
private final class BackgroundWork: @unchecked Sendable {
    var id = UIBackgroundTaskIdentifier.invalid

    func end(_ app: UIApplication) {
        guard id != .invalid else { return }
        app.endBackgroundTask(id)
        id = .invalid
    }
}
