import SwiftUI
import WebKit

/// The website inside the app. Cookies live in the default (persistent) store, so sign-in is kept.
/// Pages of our site stay here; `cogaudio://` links go to the app itself; web, mail and phone links open outside; anything else is blocked.
struct SiteView: UIViewRepresentable {
    let start: URL
    let controller: SiteController
    let onAppLink: @MainActor (URL) -> Void
    let onSignOut: @MainActor () -> Void

    func makeCoordinator() -> Coordinator {
        Coordinator(onAppLink: onAppLink, onSignOut: onSignOut)
    }

    func makeUIView(context: Context) -> WKWebView {
        let config = WKWebViewConfiguration()
        config.websiteDataStore = .default()
        // Lets the site tell the iPhone app apart from Safari (App\Support\IphoneApp::isApp), and which build it is, for its update prompts.
        let build = Int((Bundle.main.object(forInfoDictionaryKey: "CFBundleVersion") as? String) ?? "") ?? 1
        config.applicationNameForUserAgent = "Mobile/15E148 COGAudioApp-iOS/\(build)"
        // "From my Music" on the mixer page (Music/MusicPicker.swift): only our own pages may ask (checked there).
        let music = MusicPicker(siteHost: Site.host, siteOrigin: Site.origin)
        config.setURLSchemeHandler(music, forURLScheme: MusicPick.scheme)
        config.userContentController.add(music, name: MusicPick.handlerName)

        let view = WKWebView(frame: .zero, configuration: config)
        view.navigationDelegate = context.coordinator
        view.uiDelegate = context.coordinator
        view.allowsBackForwardNavigationGestures = true
        controller.load = { [weak view] url in
            view?.load(URLRequest(url: url))
        }
        view.load(URLRequest(url: start))
        return view
    }

    func updateUIView(_ view: WKWebView, context: Context) {}

    final class Coordinator: NSObject, WKNavigationDelegate, WKUIDelegate {
        // itms-services: the site's "Update now" installs the new build (Admin > App versions).
        private static let openOutside: Set<String> = ["http", "https", "mailto", "tel", "itms-services"]

        private let onAppLink: @MainActor (URL) -> Void
        private let onSignOut: @MainActor () -> Void

        init(onAppLink: @escaping @MainActor (URL) -> Void, onSignOut: @escaping @MainActor () -> Void) {
            self.onAppLink = onAppLink
            self.onSignOut = onSignOut
        }

        static func isOurs(_ url: URL) -> Bool {
            url.scheme == "https" && url.host == Site.host
        }

        static func isAppLink(_ url: URL) -> Bool {
            url.scheme?.lowercased() == Pairing.scheme
        }

        func webView(
            _ webView: WKWebView,
            decidePolicyFor action: WKNavigationAction,
            decisionHandler: @escaping (WKNavigationActionPolicy) -> Void
        ) {
            guard let url = action.request.url else { return decisionHandler(.cancel) }

            // Handed to the app itself, never to another app, and only from our own page (not from an embed).
            if Self.isAppLink(url) {
                let fromOurPage = action.targetFrame?.isMainFrame == true && Self.isOurs(action.sourceFrame.request.url ?? url)
                if fromOurPage {
                    onAppLink(url)
                }
                return decisionHandler(.cancel)
            }

            // Embeds inside a page (a map, a video) load in place.
            if let frame = action.targetFrame, !frame.isMainFrame {
                return decisionHandler(.allow)
            }

            if Self.isOurs(url) || url.absoluteString == "about:blank" {
                if url.path == "/logout" && action.request.httpMethod == "POST" {
                    onSignOut()
                }
                return decisionHandler(.allow)
            }

            if let scheme = url.scheme?.lowercased(), Self.openOutside.contains(scheme) {
                UIApplication.shared.open(url)
            }
            decisionHandler(.cancel)
        }

        /// Links with target="_blank": ours open here, app links go to the app, others outside the app.
        func webView(
            _ webView: WKWebView,
            createWebViewWith configuration: WKWebViewConfiguration,
            for action: WKNavigationAction,
            windowFeatures: WKWindowFeatures
        ) -> WKWebView? {
            if let url = action.request.url {
                if Self.isAppLink(url) {
                    // Never from a new window: app links come only from our own main page.
                } else if Self.isOurs(url) {
                    webView.load(action.request)
                } else if let scheme = url.scheme?.lowercased(), Self.openOutside.contains(scheme) {
                    UIApplication.shared.open(url)
                }
            }
            return nil
        }
    }
}
