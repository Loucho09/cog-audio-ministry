import BackgroundTasks
import SwiftUI
import UIKit
import UserNotifications

/// The site full screen. The duty alarm screen opens from the site (`cogaudio://alarm`, Settings > Duty alarm).
@main
struct COGAudioApp: App {
    init() {
        BackgroundRefresh.register()
        // Only phones that watch churches: iOS may have started the app for an arrival.
        Arrivals.wake()
        // Only members who picked the message style: shows the pop-up also while the app is open.
        if PhoneStore().style == .message {
            UNUserNotificationCenter.current().delegate = MessageShower.shared
        }
    }

    var body: some Scene {
        WindowGroup {
            RootView()
        }
    }
}

struct RootView: View {
    @StateObject private var alarm = DutyAlarm.shared
    @StateObject private var site = SiteController()
    @StateObject private var arrivals = Arrivals.shared
    /// UI tests start the app with `-open-alarm`.
    @State private var showAlarm = ProcessInfo.processInfo.arguments.contains("-open-alarm")
    @Environment(\.scenePhase) private var scenePhase

    var body: some View {
        SiteView(start: Site.start, controller: site, onAppLink: openAppLink, onSignOut: signedOut)
            .ignoresSafeArea(edges: .bottom)
            .sheet(isPresented: $showAlarm) {
                AlarmScreen(alarm: alarm, arrivals: arrivals, openOnSite: openOnSite)
            }
            .onChange(of: arrivals.linkToOpen) { _, link in
                guard let link = link else { return }
                arrivals.linkToOpen = nil
                if link.host == Site.host {
                    showAlarm = false
                    site.open(link)
                } else {
                    UIApplication.shared.open(link)
                }
            }
            .onChange(of: scenePhase, initial: true) { _, phase in
                if phase == .active {
                    Task {
                        await alarm.refresh()
                        await arrivals.refresh()
                    }
                } else if phase == .background, alarm.isOn {
                    BackgroundRefresh.schedule()
                }
            }
    }

    /// `cogaudio://connect?code=` and `cogaudio://alarm`, caught by the web view.
    private func openAppLink(_ url: URL) {
        if let code = Pairing.code(from: url) {
            showAlarm = true
            Task { await alarm.connect(code: code) }
        } else if Pairing.isAlarmLink(url) {
            showAlarm = true
        }
    }

    private func openOnSite(_ url: URL) {
        showAlarm = false
        site.open(url)
    }

    /// Signing out on the site disconnects this phone there too; the phone forgets its key and alarms now.
    private func signedOut() {
        Task { await alarm.turnOff() }
    }
}

/// Lets SwiftUI ask the web view to open a page.
@MainActor
final class SiteController: ObservableObject {
    var load: ((URL) -> Void)?

    func open(_ url: URL) {
        load?(url)
    }
}

/// iOS runs this now and then (never on a schedule we choose) to fetch new duties and set their alarms.
enum BackgroundRefresh {
    static let identifier = "online.cogaudioministry.app.refresh"

    static func register() {
        _ = BGTaskScheduler.shared.register(forTaskWithIdentifier: BackgroundRefresh.identifier, using: nil) { task in
            BackgroundRefresh.schedule()
            let work = Task { @MainActor in
                let answered = await DutyAlarm.shared.refresh()
                await Arrivals.shared.refresh()
                if !Task.isCancelled {
                    task.setTaskCompleted(success: answered)
                }
            }
            task.expirationHandler = {
                work.cancel()
                task.setTaskCompleted(success: false)
            }
        }
    }

    /// Asks iOS for the next refresh, not before 4 hours from now.
    static func schedule() {
        let request = BGAppRefreshTaskRequest(identifier: BackgroundRefresh.identifier)
        request.earliestBeginDate = Date(timeIntervalSinceNow: 4 * 3600)
        try? BGTaskScheduler.shared.submit(request)
    }
}
