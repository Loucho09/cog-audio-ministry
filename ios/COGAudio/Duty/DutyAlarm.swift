import Foundation

/// What the alarm screen shows.
struct AlarmState: Equatable {
    enum Step: Equatable {
        case idle
        /// The site was opened to say yes; no code came back yet.
        case waitingForSite
        case connecting
        case failed
        /// The site no longer knows this phone.
        case disconnected
    }

    var on = false
    var step: Step = .idle
    var early: Early = .standard
    var style: RingStyle = .standard
    var next: Ring?
    /// False while the phone never got an answer from the site.
    var hasDuties = false
    /// The site has a newer version of this app.
    var newVersion = false
    /// iOS 26 or later (AlarmKit).
    var canRing = PhoneAlarm.isSupported
    /// The member said no to alarms for this app.
    var refused = false
    /// After "Test the alarm".
    var testMessage: String?
}

/// The duty alarm of this phone. Screens and the background refresh only call this class.
///
/// It connects the phone to the site, keeps the member's duties, and after every change sets one AlarmKit alarm per ring.
@MainActor
final class DutyAlarm: ObservableObject {
    static let shared = DutyAlarm()

    static let testSeconds = 10

    @Published private(set) var state = AlarmState()

    private let store: PhoneStore
    private let site: Site
    private let phone: PhoneAlarm
    private let ownVersion: Int

    /// Kept in memory only, until the site's code comes back.
    private var verifier: String?
    private var step: AlarmState.Step = .idle
    private var refused = false
    private var testMessage: String?
    private var rearming = false
    private var rearmAgain = false

    init(store: PhoneStore = PhoneStore(), site: Site = Site()) {
        self.store = store
        self.site = site
        self.phone = PhoneAlarm(store: store)
        self.ownVersion = Int((Bundle.main.object(forInfoDictionaryKey: "CFBundleVersion") as? String) ?? "") ?? 0
        update()
    }

    var isOn: Bool { store.key != nil }

    var nextAlarm: Ring? { state.next }

    /// Starts connecting with a new secret. Returns the site's page to open in the web view.
    func turnOn() -> URL? {
        let verifier = Pairing.newVerifier()
        self.verifier = verifier
        store.removedBySite = false
        step = .waitingForSite
        update()
        return Site.connectPage(challenge: Pairing.challenge(for: verifier))
    }

    /// The site handed over the code (`cogaudio://connect?code=`). Anyone can open such a link, so without a waiting secret nothing happens.
    func connect(code: String) async {
        guard Pairing.isCode(code), step != .connecting, let verifier = verifier else { return }
        step = .connecting
        update()

        let paired = await site.pair(code: code, verifier: verifier)

        // Turned off, or started again with a new secret, while the site was thinking.
        guard self.verifier == verifier else { return }

        guard let key = paired else {
            step = .failed
            update()
            return
        }

        self.verifier = nil
        await phone.cancelAll()
        store.disconnect()
        guard store.saveKey(key) else {
            step = .failed
            update()
            return
        }
        store.removedBySite = false
        step = .idle
        update()
        _ = await refresh()
        BackgroundRefresh.schedule()
    }

    /// Gets the duties from the site and sets the alarms again. False when there was no answer: then the old ones stay.
    @discardableResult
    func refresh() async -> Bool {
        guard let key = store.key else {
            await rearm()
            return false
        }

        let answer = await site.duties(key: key)

        // Turned off, or connected again, while the site was thinking.
        guard store.key == key else { return false }

        switch answer {
        case .duties(let list):
            store.list = list
            await rearm()
            return true
        case .notConnected:
            await forget(bySite: true)
            return true
        case .noAnswer:
            await rearm()
            return false
        }
    }

    func setEarly(_ early: Early) async {
        guard early != store.early else { return }
        store.early = early
        update()
        await rearm()
    }

    /// The rings are set again the new way: AlarmKit alarms, or message pop-ups.
    func setStyle(_ style: RingStyle) async {
        guard style != store.style else { return }
        store.style = style
        update()
        await rearm()
    }

    /// Works offline too: the phone forgets its key at once, so it cannot be used any more.
    func turnOff() async {
        let key = store.key
        await forget(bySite: false)
        if let key = key {
            await site.disconnect(key: key)
        }
    }

    /// One alarm in a few seconds, so the member sees and hears how it rings.
    func test() async {
        let result = await phone.test(in: TimeInterval(DutyAlarm.testSeconds), title: NSLocalizedString("Test alarm", comment: "Lock screen title of the test alarm"))
        switch result {
        case .set:
            refused = false
            testMessage = String(format: NSLocalizedString("Rings in %d seconds. Lock your phone to see how it looks.", comment: ""), DutyAlarm.testSeconds)
        case .refused:
            refused = true
            testMessage = nil
        case .failed, .unsupported:
            testMessage = NSLocalizedString("The test alarm could not be set. Try again.", comment: "")
        }
        update()
    }

    // MARK: - Inside

    private func forget(bySite: Bool) async {
        store.disconnect()
        store.removedBySite = bySite
        verifier = nil
        step = .idle
        update()
        await phone.cancelAll()
        Arrivals.shared.stop()
        update()
    }

    /// Sets the phone's alarms from what the phone knows. One run at a time; a call during a run runs once more after it.
    private func rearm() async {
        if rearming {
            rearmAgain = true
            return
        }
        rearming = true
        repeat {
            rearmAgain = false
            if isOn {
                let result = await phone.replace(with: times().rings(after: Date()), fallbackTitle: NSLocalizedString("Duty alarm", comment: ""))
                refused = result == .refused
            } else {
                await phone.cancelAll()
            }
        } while rearmAgain
        rearming = false
        update()
    }

    private func times() -> AlarmTimes {
        AlarmTimes(duties: store.list?.duties ?? [], early: store.early)
    }

    private func update() {
        let on = isOn
        let list = store.list
        var next = AlarmState()
        next.on = on
        next.step = step != .idle || on ? step : (store.removedBySite ? .disconnected : .idle)
        next.early = store.early
        next.style = store.style
        next.next = on ? times().next(after: Date()) : nil
        next.hasDuties = list != nil
        next.newVersion = (list?.latestVersion ?? 0) > ownVersion && ownVersion > 0
        next.refused = refused
        next.testMessage = testMessage
        if next != state {
            state = next
        }
    }
}
