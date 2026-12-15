import SwiftUI
import UIKit

/// The duty alarm screen (a sheet over the site). Words: en.lproj and fil.lproj Localizable.strings.
struct AlarmScreen: View {
    @ObservedObject var alarm: DutyAlarm
    @ObservedObject var arrivals: Arrivals
    /// Closes this sheet and opens a page of the site in the web view.
    let openOnSite: (URL) -> Void

    @Environment(\.dismiss) private var dismiss
    @Environment(\.openURL) private var openURL
    @State private var early: Early = .standard
    @State private var style: RingStyle = .standard

    private static let accent = Color(red: 0.008, green: 0.518, blue: 0.780)

    var body: some View {
        NavigationStack {
            Form {
                if alarm.state.canRing {
                    alarmParts
                } else {
                    Section {
                        Text("The duty alarm needs iOS 26 or later. Update this iPhone in Settings > General > Software Update.")
                    }
                }

                if alarm.state.newVersion {
                    Section {
                        Text("There is a newer version of this app.")
                        Button("Get the new version") {
                            openOnSite(Site.appPage)
                        }
                    }
                }
            }
            .navigationTitle("Duty alarm")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .confirmationAction) {
                    Button("Done") { dismiss() }
                }
            }
        }
        .tint(AlarmScreen.accent)
        .onAppear {
            early = alarm.state.early
            style = alarm.state.style
        }
        .task {
            await arrivals.refresh()
        }
        .onChange(of: early) { _, value in
            Task { await alarm.setEarly(value) }
        }
        .onChange(of: style) { _, value in
            Task { await alarm.setStyle(value) }
        }
    }

    @ViewBuilder
    private var alarmParts: some View {
        Section {
            if alarm.state.on {
                Text("The alarm is on.")
                    .accessibilityIdentifier("alarm-state")
                Button("Turn off the alarm", role: .destructive) {
                    Task { await alarm.turnOff() }
                }
                .frame(minHeight: 44)
            } else {
                Text("The alarm is off.")
                    .accessibilityIdentifier("alarm-state")
                Button("Turn on the alarm") {
                    if let page = alarm.turnOn() {
                        openOnSite(page)
                    }
                }
                .frame(minHeight: 44)
                .accessibilityIdentifier("alarm-turn-on")
            }
        } footer: {
            if alarm.state.on {
                Text("Rings before every duty you accepted.")
            } else {
                Text("You say yes on the site, then come back here.")
            }
        }

        if alarm.state.step != .idle {
            Section {
                stepText
                    .accessibilityIdentifier("alarm-step")
            }
        }

        if alarm.state.refused {
            Section {
                Text("Alarms are off for this app, so it cannot ring.")
                Button("Open settings") {
                    if let settings = URL(string: UIApplication.openSettingsURLString) {
                        openURL(settings)
                    }
                }
            }
        }

        Section("Ring this early") {
            Picker("Ring this early", selection: $early) {
                Text("2 hours").tag(Early.twoHours)
                Text("1 hour").tag(Early.oneHour)
                Text("30 minutes").tag(Early.halfHour)
            }
            .pickerStyle(.segmented)
            .labelsHidden()
        }

        Section {
            Picker("How it rings", selection: $style) {
                Text("Alarm").tag(RingStyle.alarm)
                Text("Message").tag(RingStyle.message)
            }
            .pickerStyle(.segmented)
            .labelsHidden()
            .accessibilityIdentifier("alarm-style")
        } header: {
            Text("How it rings")
        } footer: {
            if style == .message {
                Text("A short pop-up, like a text. It uses your notification sound once. On silent or in a Focus it only shows.")
            } else {
                Text("Full screen. Rings until you stop it, also on silent.")
            }
        }

        if alarm.state.on {
            Section {
                nextAlarm
            } header: {
                Text("Next alarm")
            } footer: {
                Text("iPhones do not let the app check for new duties often. Open the app now and then so new duties get their alarm.")
            }
        }

        Section {
            Button("Test the alarm") {
                Task { await alarm.test() }
            }
            .frame(minHeight: 44)
            .accessibilityIdentifier("alarm-test")

            if let message = alarm.state.testMessage {
                Text(message)
                    .font(.footnote)
                    .accessibilityIdentifier("alarm-test-status")
            }
        }

        if alarm.state.on {
            arrivalParts
        }
    }

    /// Church arrival alerts (Arrivals): one line on where they stand, and the one button that moves them on.
    @ViewBuilder
    private var arrivalParts: some View {
        Section {
            Text(arrivalText)
                .accessibilityIdentifier("arrival-state")
            if let button = arrivalButton {
                Button(button) {
                    if arrivals.step == .siteOff {
                        openOnSite(Site.arrivalPage)
                    } else {
                        arrivals.allow { openURL($0) }
                    }
                }
                .frame(minHeight: 44)
            }
        } header: {
            Text("Church arrival alerts")
        }
    }

    private var arrivalText: LocalizedStringKey {
        switch arrivals.step {
        case .siteOff:
            return "A short welcome when you arrive at one of our churches. Turn it on in Settings on the website first."
        case .needLocation:
            return "Allow location so your phone can tell when you arrive at church. Your phone checks this by itself; the website never gets your location."
        case .needAlways:
            return "Choose \"Change to Always Allow\" so it also works while the app is closed."
        case .locationInSettings:
            return "In Settings, set Location to \"Always\" for this app so it also works while the app is closed."
        case .needNotifications:
            return "Allow notifications so the welcome can show."
        case .notificationsInSettings:
            return "Notifications are off for this app. Turn them on in Settings so the welcome can show."
        case .waiting:
            return "Ready. Your phone starts watching for our churches the next time it gets your arrival alerts from the website."
        case .on:
            return "On. You get a short welcome when you arrive at one of our churches."
        case .unavailable:
            return "This iPhone cannot watch for arrivals."
        }
    }

    private var arrivalButton: LocalizedStringKey? {
        switch arrivals.step {
        case .siteOff: return "Open Settings"
        case .needLocation: return "Allow location"
        case .needAlways: return "Allow all the time"
        case .needNotifications: return "Allow notifications"
        case .locationInSettings, .notificationsInSettings: return "Open settings"
        case .waiting, .on, .unavailable: return nil
        }
    }

    @ViewBuilder
    private var stepText: some View {
        switch alarm.state.step {
        case .waitingForSite:
            Text("Not connected yet. Finish on the site, or turn the alarm on again.")
        case .connecting:
            Text("Connecting…")
        case .failed:
            Text("This did not work. Check your internet and turn the alarm on again.")
        case .disconnected:
            Text("This phone is no longer connected, so it does not ring. Turn the alarm on again.")
        case .idle:
            EmptyView()
        }
    }

    @ViewBuilder
    private var nextAlarm: some View {
        if let ring = alarm.state.next {
            VStack(alignment: .leading, spacing: 4) {
                Text(ring.at.formatted(date: .complete, time: .shortened))
                    .font(.body.monospaced())
                ForEach(ring.duties, id: \.id) { duty in
                    Text(verbatim: [duty.service, duty.duty].filter { !$0.isEmpty }.joined(separator: " - "))
                        .foregroundStyle(.secondary)
                }
            }
            .accessibilityElement(children: .combine)
            .accessibilityIdentifier("alarm-next")
        } else if alarm.state.hasDuties {
            Text("No alarm set. When you accept a duty, its alarm shows here.")
        } else {
            Text("We could not get your duties yet. The app tries again when there is internet.")
        }
    }
}
