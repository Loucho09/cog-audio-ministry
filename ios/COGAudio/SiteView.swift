import SwiftUI
import WebKit

/// The website inside the app. Cookies live in the default (persistent) store, so sign-in is kept.
/// Pages of our site stay here; web, mail and phone links open outside the app; anything else is blocked.
struct SiteView: UIViewRepresentable {
    let start: URL

    func makeCoordinator() -> Coordinator { Coordinator() }

    func makeUIView(context: Context) -> WKWebView {
        let config = WKWebViewConfiguration()
        config.websiteDataStore = .default()
        // Lets the site tell the iPhone app apart from Safari (used from slice 2).
        config.applicationNameForUserAgent = "Mobile/15E148 COGAudioApp-iOS/1"

        let view = WKWebView(frame: .zero, configuration: config)
        view.navigationDelegate = context.coordinator
        view.uiDelegate = context.coordinator
        view.allowsBackForwardNavigationGestures = true
        view.load(URLRequest(url: start))
        return view
    }

    func updateUIView(_ view: WKWebView, context: Context) {}

    final class Coordinator: NSObject, WKNavigationDelegate, WKUIDelegate {
        private static let openOutside: Set<String> = ["http", "https", "mailto", "tel"]

        static func isOurs(_ url: URL) -> Bool {
            url.scheme == "https" && url.host == Site.host
        }

        func webView(
            _ webView: WKWebView,
            decidePolicyFor action: WKNavigationAction,
            decisionHandler: @escaping (WKNavigationActionPolicy) -> Void
        ) {
            // Embeds inside a page (a map, a video) load in place.
            if let frame = action.targetFrame, !frame.isMainFrame {
                return decisionHandler(.allow)
            }

            guard let url = action.request.url else { return decisionHandler(.cancel) }

            if Self.isOurs(url) || url.absoluteString == "about:blank" {
                return decisionHandler(.allow)
            }

            if let scheme = url.scheme?.lowercased(), Self.openOutside.contains(scheme) {
                UIApplication.shared.open(url)
            }
            decisionHandler(.cancel)
        }

        /// Links with target="_blank": ours open here, others outside the app.
        func webView(
            _ webView: WKWebView,
            createWebViewWith configuration: WKWebViewConfiguration,
            for action: WKNavigationAction,
            windowFeatures: WKWindowFeatures
        ) -> WKWebView? {
            if let url = action.request.url {
                if Self.isOurs(url) {
                    webView.load(action.request)
                } else if let scheme = url.scheme?.lowercased(), Self.openOutside.contains(scheme) {
                    UIApplication.shared.open(url)
                }
            }
            return nil
        }
    }
}
