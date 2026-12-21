import XCTest

// This target compiles COGAudio/Music/MusicPick.swift itself (ios/project.yml), so no app is needed to run it.

final class MusicPickTests: XCTestCase {
    func testProtectedOrCloudOnlySongsAreLocked() {
        let file = URL(string: "ipod-library://item/item.m4a?id=1")!
        XCTAssertEqual(MusicPick.choice(assetURL: file, isProtected: false), .ok(file))
        XCTAssertEqual(MusicPick.choice(assetURL: file, isProtected: true), .locked)
        XCTAssertEqual(MusicPick.choice(assetURL: nil, isProtected: false), .locked)
    }

    func testOnlyOurOwnSitePagesMayAsk() {
        let host = "cogaudioministry.online"
        XCTAssertTrue(MusicPick.mayAsk(from: URL(string: "https://cogaudioministry.online/training/simulator"), siteHost: host))
        XCTAssertFalse(MusicPick.mayAsk(from: URL(string: "http://cogaudioministry.online/training/simulator"), siteHost: host))
        XCTAssertFalse(MusicPick.mayAsk(from: URL(string: "https://cogaudioministry.online.evil.example/"), siteHost: host))
        XCTAssertFalse(MusicPick.mayAsk(from: URL(string: "https://www.youtube.com/embed/x"), siteHost: host))
        XCTAssertFalse(MusicPick.mayAsk(from: nil, siteHost: host))
    }

    func testTheSongAddressNamesOnlyFilesThisAppMade() {
        let name = MusicPick.newFileName()
        let url = MusicPick.pageURL(forFile: name)

        XCTAssertEqual(url?.absoluteString, "cogsong://song/\(name)")
        XCTAssertEqual(url.flatMap(MusicPick.fileName(from:)), name)
        XCTAssertNil(MusicPick.pageURL(forFile: "../secret.m4a"))
        for odd in ["cogsong://song/../../Library/x.m4a", "cogsong://song/notes.txt", "cogsong://other/\(name)",
                    "https://song/\(name)", "cogsong://song/a/\(name)"] {
            XCTAssertNil(MusicPick.fileName(from: URL(string: odd)!), odd)
        }
    }

    func testDisplayNameIsAPlainFileName() {
        XCTAssertEqual(MusicPick.displayName(title: "Amazing Grace"), "Amazing Grace.m4a")
        XCTAssertEqual(MusicPick.displayName(title: "AC/DC: Live"), "AC DC  Live.m4a")
        XCTAssertEqual(MusicPick.displayName(title: nil), "Song.m4a")
        XCTAssertEqual(MusicPick.displayName(title: "  "), "Song.m4a")
    }

    func testTheAnswerIsJSONSoATitleCannotBreakOut() {
        XCTAssertEqual(MusicPick.answerScript(["error": "locked"]), #"window.cogMusicPicked && window.cogMusicPicked({"error":"locked"});"#)

        let script = MusicPick.answerScript(["name": #"x"});alert(1);//.m4a"#, "url": "cogsong://song/a.m4a"])
        XCTAssertTrue(script.contains(#""name":"x\"});alert(1);\/\/.m4a""#), script)
    }
}
