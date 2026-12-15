import Foundation
import Security

/// What this phone remembers. The key is in the Keychain (this device only, never synced or backed up to another phone,
/// readable after the first unlock so a background refresh can use it). Settings and the alarms set are in UserDefaults.
final class PhoneStore {
    private let defaults: UserDefaults

    init(defaults: UserDefaults = .standard) {
        self.defaults = defaults
        // The Keychain outlives a reinstall, UserDefaults does not: a fresh install forgets an old key.
        if !defaults.bool(forKey: "alarm.installed") {
            _ = Keychain.write("alarm-key", nil)
            defaults.set(true, forKey: "alarm.installed")
        }
    }

    var key: String? {
        Keychain.read("alarm-key")
    }

    /// Saves (or with nil removes) the key. False when the Keychain refused to save it.
    @discardableResult
    func saveKey(_ value: String?) -> Bool {
        Keychain.write("alarm-key", value)
    }

    var early: Early {
        get { Early(rawValue: defaults.integer(forKey: "alarm.early")) ?? .standard }
        set { defaults.set(newValue.rawValue, forKey: "alarm.early") }
    }

    var style: RingStyle {
        get { defaults.string(forKey: "alarm.style").flatMap { RingStyle(rawValue: $0) } ?? .standard }
        set { defaults.set(newValue.rawValue, forKey: "alarm.style") }
    }

    /// The last good answer of the site. Nil when there was none yet.
    var list: DutyList? {
        get { defaults.string(forKey: "alarm.list").flatMap { DutyList.from($0) } }
        set { put(newValue?.json, "alarm.list") }
    }

    /// The site no longer knows this phone, and the member was not told yet.
    var removedBySite: Bool {
        get { defaults.bool(forKey: "alarm.removed-by-site") }
        set { defaults.set(newValue, forKey: "alarm.removed-by-site") }
    }

    /// AlarmKit ids of the duty alarms set now, so they can be cancelled.
    var alarmIds: [UUID] {
        get { (defaults.stringArray(forKey: "alarm.ids") ?? []).compactMap { UUID(uuidString: $0) } }
        set { defaults.set(newValue.map { $0.uuidString }, forKey: "alarm.ids") }
    }

    /// What those alarms are (times and titles), so the same list is not set twice.
    var alarmsSet: String? {
        get { defaults.string(forKey: "alarm.set") }
        set { put(newValue, "alarm.set") }
    }

    /// True once message pop-ups were set, so cancelling only touches notifications on phones that used them.
    var messagesSet: Bool {
        get { defaults.bool(forKey: "alarm.messages") }
        set { defaults.set(newValue, forKey: "alarm.messages") }
    }

    /// Everything of the connection. How early and how to ring stay. The alarms are cancelled by PhoneAlarm.
    func disconnect() {
        saveKey(nil)
        list = nil
    }

    private func put(_ value: String?, _ name: String) {
        if let value = value {
            defaults.set(value, forKey: name)
        } else {
            defaults.removeObject(forKey: name)
        }
    }
}

private enum Keychain {
    private static let service = "online.cogaudioministry.app.duty-alarm"

    static func read(_ account: String) -> String? {
        var query = base(account)
        query[kSecReturnData as String] = true
        query[kSecMatchLimit as String] = kSecMatchLimitOne

        var item: CFTypeRef?
        guard SecItemCopyMatching(query as CFDictionary, &item) == errSecSuccess, let data = item as? Data else { return nil }
        return String(data: data, encoding: .utf8)
    }

    @discardableResult
    static func write(_ account: String, _ value: String?) -> Bool {
        SecItemDelete(base(account) as CFDictionary)
        guard let value = value else { return true }

        var item = base(account)
        item[kSecValueData as String] = Data(value.utf8)
        item[kSecAttrAccessible as String] = kSecAttrAccessibleAfterFirstUnlockThisDeviceOnly
        return SecItemAdd(item as CFDictionary, nil) == errSecSuccess
    }

    private static func base(_ account: String) -> [String: Any] {
        [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
            kSecAttrSynchronizable as String: false,
        ]
    }
}
