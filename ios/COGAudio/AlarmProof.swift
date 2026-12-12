import Foundation
import SwiftUI
#if canImport(AlarmKit)
import AlarmKit
#endif

/// Slice 1 only: proves that Apple's AlarmKit (iOS 26+) lets this app ask for alarm access
/// and set one real alarm. The real duty alarm comes in slice 3.
@MainActor
final class AlarmProof: ObservableObject {
    @Published var status = "Alarm: not tried"

    func ringSoon(seconds: TimeInterval) async {
        #if canImport(AlarmKit)
        if #available(iOS 26.0, *) {
            await schedule(at: Date().addingTimeInterval(seconds))
            return
        }
        #endif
        status = "Alarm: needs iOS 26"
    }

    #if canImport(AlarmKit)
    @available(iOS 26.0, *)
    private func schedule(at date: Date) async {
        let manager = AlarmManager.shared
        do {
            let state = try await manager.requestAuthorization()
            guard state == .authorized else {
                status = "Alarm: not allowed"
                return
            }

            let alert = AlarmPresentation.Alert(
                title: "Duty alarm test",
                stopButton: AlarmButton(text: "Stop", textColor: .white, systemImageName: "stop.circle")
            )
            let attributes = AlarmAttributes<ProofAlarmData>(
                presentation: AlarmPresentation(alert: alert),
                tintColor: Color(red: 0.008, green: 0.518, blue: 0.780)
            )
            let config = AlarmManager.AlarmConfiguration<ProofAlarmData>.alarm(
                schedule: .fixed(date),
                attributes: attributes
            )
            _ = try await manager.schedule(id: UUID(), configuration: config)
            status = "Alarm: set for \(date.formatted(date: .omitted, time: .standard))"
        } catch {
            status = "Alarm: failed (\(error.localizedDescription))"
        }
    }
    #endif
}

#if canImport(AlarmKit)
@available(iOS 26.0, *)
struct ProofAlarmData: AlarmMetadata {}
#endif
