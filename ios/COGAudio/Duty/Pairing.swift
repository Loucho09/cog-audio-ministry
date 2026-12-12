import CryptoKit
import Foundation
import Security

/// Connecting this phone, PKCE style (app/Services/DutyAlarm.php): the app keeps a secret (verifier) and opens the site with its
/// SHA-256 in base64url (challenge, 43 characters). The site hands back a one-time code, useless without the verifier.
enum Pairing {
    static let scheme = "cogaudio"

    /// 32 random bytes in base64url: 43 characters.
    static func newVerifier() -> String {
        var bytes = [UInt8](repeating: 0, count: 32)
        let status = SecRandomCopyBytes(kSecRandomDefault, bytes.count, &bytes)
        precondition(status == errSecSuccess, "No random bytes")
        return base64Url(Data(bytes))
    }

    static func challenge(for verifier: String) -> String {
        base64Url(Data(SHA256.hash(data: Data(verifier.utf8))))
    }

    static func base64Url(_ data: Data) -> String {
        data.base64EncodedString()
            .replacingOccurrences(of: "+", with: "-")
            .replacingOccurrences(of: "/", with: "_")
            .replacingOccurrences(of: "=", with: "")
    }

    /// The code from `cogaudio://connect?code=...`, or nil when the link is not one.
    static func code(from url: URL) -> String? {
        guard url.scheme?.lowercased() == scheme, url.host?.lowercased() == "connect",
              let items = URLComponents(url: url, resolvingAgainstBaseURL: false)?.queryItems,
              let code = items.first(where: { $0.name == "code" })?.value,
              isCode(code) else { return nil }
        return code
    }

    /// Is this `cogaudio://alarm`?
    static func isAlarmLink(_ url: URL) -> Bool {
        url.scheme?.lowercased() == scheme && url.host?.lowercased() == "alarm"
    }

    static func isCode(_ text: String) -> Bool {
        matches(text, "^[A-Za-z0-9]{20,100}$")
    }

    static func isKey(_ text: String) -> Bool {
        matches(text, "^[A-Za-z0-9]{64}$")
    }

    static func isChallenge(_ text: String) -> Bool {
        matches(text, "^[A-Za-z0-9_-]{43}$")
    }

    private static func matches(_ text: String, _ pattern: String) -> Bool {
        text.range(of: pattern, options: .regularExpression) != nil
    }
}
