import SwiftUI

/// Slice 1 (proof): the site full screen, plus a test alarm button when started with `-proof`.
@main
struct COGAudioApp: App {
    var body: some Scene {
        WindowGroup {
            RootView()
        }
    }
}

struct RootView: View {
    private let showProof = ProcessInfo.processInfo.arguments.contains("-proof")
    @StateObject private var proof = AlarmProof()

    var body: some View {
        ZStack(alignment: .bottom) {
            SiteView(start: Site.start)
                .ignoresSafeArea(edges: .bottom)

            if showProof {
                VStack(spacing: 8) {
                    Text(proof.status)
                        .font(.footnote.monospaced())
                        .accessibilityIdentifier("proof-status")
                    Button("Test alarm in 20 seconds") {
                        Task { await proof.ringSoon(seconds: 20) }
                    }
                    .buttonStyle(.borderedProminent)
                    .accessibilityIdentifier("proof-test-alarm")
                }
                .padding()
                .background(.regularMaterial, in: RoundedRectangle(cornerRadius: 6))
                .padding()
            }
        }
    }
}

enum Site {
    static let host = "cogaudioministry.online"
    static let start = URL(string: "https://\(host)/login")!
}
