import AVFoundation
import MediaPlayer
import UIKit
import WebKit

/// "From my Music" on the mixer page (brain/Features/mixer-song-sources.md; the rules are in MusicPick.swift).
/// The page posts to the `cogMusic` handler; this opens the iPhone's music list, copies the chosen song to a temporary .m4a with
/// AVAssetExportSession and tells the page its cogsong:// address, which this class also serves (WKURLSchemeHandler).
/// The song stays on the iPhone: only the page inside this app reads it, and the next pick deletes the earlier copy.
/// Kept alive by the web view's configuration (it holds both the handler and the scheme handler) for as long as the site is shown.
@MainActor
final class MusicPicker: NSObject, WKScriptMessageHandler, WKURLSchemeHandler, MPMediaPickerControllerDelegate {
    private let siteHost: String
    private let siteOrigin: String
    private weak var webView: WKWebView?
    private var export: AVAssetExportSession?
    private let folder = FileManager.default.temporaryDirectory.appendingPathComponent("cogsong", isDirectory: true)

    init(siteHost: String, siteOrigin: String) {
        self.siteHost = siteHost
        self.siteOrigin = siteOrigin
        super.init()
        clearCopies()
    }

    // MARK: the page asks

    func userContentController(_ controller: WKUserContentController, didReceive message: WKScriptMessage) {
        guard message.name == MusicPick.handlerName, message.frameInfo.isMainFrame,
              MusicPick.mayAsk(from: message.frameInfo.request.url, siteHost: siteHost),
              let webView = message.webView else { return }
        self.webView = webView

        switch MPMediaLibrary.authorizationStatus() {
        case .authorized:
            present()
        case .notDetermined:
            MPMediaLibrary.requestAuthorization { status in
                Task { @MainActor in
                    if status == .authorized { self.present() } else { self.answer(["error": "denied"]) }
                }
            }
        default:
            answer(["error": "denied"])
        }
    }

    private func present() {
        guard let top = topController() else { return answer(["error": "failed"]) }
        let picker = MPMediaPickerController(mediaTypes: .music)
        picker.allowsPickingMultipleItems = false
        picker.showsCloudItems = false
        picker.delegate = self
        top.present(picker, animated: true)
    }

    private func topController() -> UIViewController? {
        var top = webView?.window?.rootViewController
        while let next = top?.presentedViewController { top = next }
        return top
    }

    // MARK: the member picks

    func mediaPickerDidCancel(_ mediaPicker: MPMediaPickerController) {
        mediaPicker.dismiss(animated: true)
        answer(["error": "cancelled"])
    }

    func mediaPicker(_ mediaPicker: MPMediaPickerController, didPickMediaItems collection: MPMediaItemCollection) {
        mediaPicker.dismiss(animated: true)
        guard let item = collection.items.first else { return answer(["error": "cancelled"]) }

        switch MusicPick.choice(assetURL: item.assetURL, isProtected: item.hasProtectedAsset) {
        case .locked:
            answer(["error": "locked"])
        case .ok(let assetURL):
            copy(assetURL, name: MusicPick.displayName(title: item.title))
        }
    }

    /// Copies the song to a temporary .m4a (the page cannot read ipod-library:// addresses), deleting earlier copies first.
    private func copy(_ assetURL: URL, name: String) {
        clearCopies()
        let fileName = MusicPick.newFileName()
        guard let pageURL = MusicPick.pageURL(forFile: fileName),
              (try? FileManager.default.createDirectory(at: folder, withIntermediateDirectories: true)) != nil,
              let session = AVAssetExportSession(asset: AVURLAsset(url: assetURL), presetName: AVAssetExportPresetAppleM4A)
        else { return answer(["error": "failed"]) }

        session.outputURL = folder.appendingPathComponent(fileName)
        session.outputFileType = .m4a
        export = session
        session.exportAsynchronously { [weak self] in
            let done = session.status == .completed
            Task { @MainActor in
                self?.export = nil
                self?.answer(done ? ["url": pageURL.absoluteString, "name": name] : ["error": "failed"])
            }
        }
    }

    private func answer(_ answer: [String: String]) {
        webView?.evaluateJavaScript(MusicPick.answerScript(answer))
    }

    private func clearCopies() {
        try? FileManager.default.removeItem(at: folder)
    }

    // MARK: the page fetches cogsong://song/<UUID>.m4a

    func webView(_ webView: WKWebView, start task: WKURLSchemeTask) {
        guard let url = task.request.url, let name = MusicPick.fileName(from: url),
              let data = try? Data(contentsOf: folder.appendingPathComponent(name)),
              let response = HTTPURLResponse(url: url, statusCode: 200, httpVersion: "HTTP/1.1", headerFields: [
                  "Content-Type": "audio/mp4",
                  "Content-Length": String(data.count),
                  // The page is on our site; without this its fetch() may not read the answer.
                  "Access-Control-Allow-Origin": siteOrigin,
              ])
        else {
            return task.didFailWithError(URLError(.fileDoesNotExist))
        }
        task.didReceive(response)
        task.didReceive(data)
        task.didFinish()
    }

    func webView(_ webView: WKWebView, stop task: WKURLSchemeTask) {}
}
