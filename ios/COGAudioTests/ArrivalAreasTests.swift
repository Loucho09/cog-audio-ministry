import XCTest

// This target compiles COGAudio/Arrival/ArrivalAreas.swift itself (ios/project.yml), so no app is needed to run it.

final class ArrivalAreasTests: XCTestCase {
    private let origin = "https://cogaudioministry.online"

    private func data(_ json: String) -> Data { Data(json.utf8) }

    func testReadsTheSiteAnswerAndSkipsBadAreas() {
        let answer = ArrivalAreas.from(data("""
        {"on": true, "areas": [
          {"id": 2, "latitude": 14.28, "longitude": 120.87, "radius": 50},
          {"id": 3, "latitude": 14.3, "longitude": 120.9, "radius": 75},
          {"id": 4, "latitude": 95, "longitude": 120.9, "radius": 100},
          {"id": 0, "latitude": 14.3, "longitude": 120.9, "radius": 100}
        ]}
        """))

        XCTAssertEqual(answer?.on, true)
        XCTAssertEqual(answer?.areas, [ArrivalArea(church: 2, latitude: 14.28, longitude: 120.87, radius: 50)])
    }

    func testOffMeansNoAreasAndBadTextMeansNoAnswer() {
        XCTAssertEqual(ArrivalAreas.from(data(#"{"on": false, "areas": [{"id": 2, "latitude": 1, "longitude": 1, "radius": 50}]}"#))?.areas, [])
        XCTAssertNil(ArrivalAreas.from(data("<html>wifi login</html>")))
        XCTAssertNil(ArrivalAreas.from(data(#"{"areas": []}"#)))
    }

    func testKeepsAtMostEighteenAreas() {
        let items = (1...25).map { #"{"id": \#($0), "latitude": 14, "longitude": 120, "radius": 100}"# }.joined(separator: ",")
        XCTAssertEqual(ArrivalAreas.from(data(#"{"on": true, "areas": [\#(items)]}"#))?.areas.count, ArrivalArea.most)
    }

    func testRegionNamesAndSummaryGoBothWays() {
        let areas = [
            ArrivalArea(church: 7, latitude: 14.5, longitude: 121.0, radius: 100),
            ArrivalArea(church: 2, latitude: 14.28, longitude: 120.87, radius: 50),
        ]

        XCTAssertEqual(ArrivalArea.church(of: areas[0].identifier), 7)
        XCTAssertNil(ArrivalArea.church(of: "home"))
        XCTAssertNil(ArrivalArea.church(of: "church-x"))
        XCTAssertEqual(ArrivalArea.summary(areas), ArrivalArea.summary(areas.reversed()))
        XCTAssertEqual(ArrivalArea.from(summary: ArrivalArea.summary(areas)), areas.sorted { $0.church < $1.church })
        XCTAssertEqual(ArrivalArea.from(summary: ""), [])
    }

    func testWelcomeIsShownOnlyWithATitleAndKeepsOnlySafeLinks() {
        let welcome = ArrivalWelcome.from(data(#"{"show": true, "title": " Welcome! ", "message": "Glad you are here.", "link": "https://cogaudioministry.online/roster"}"#), origin: origin)
        XCTAssertEqual(welcome, ArrivalWelcome(title: "Welcome!", message: "Glad you are here.", link: URL(string: "https://cogaudioministry.online/roster")))

        XCTAssertNil(ArrivalWelcome.from(data(#"{"show": false}"#), origin: origin))
        XCTAssertNil(ArrivalWelcome.from(data(#"{"show": true, "title": "  "}"#), origin: origin))
        XCTAssertNil(ArrivalWelcome.from(data(#"{"show": true, "title": "Hi", "link": "javascript:alert(1)"}"#), origin: origin)?.link)
        XCTAssertNil(ArrivalWelcome.from(data(#"{"show": true, "title": "Hi", "link": "http://example.com"}"#), origin: origin)?.link)
        XCTAssertNil(ArrivalWelcome.from(data(#"{"show": true, "title": "Hi", "link": null}"#), origin: origin)?.link)
    }

    func testCutsLongTexts() {
        let long = String(repeating: "a", count: 300)
        let welcome = ArrivalWelcome.from(data(#"{"show": true, "title": "\#(long)", "message": "\#(long)"}"#), origin: origin)
        XCTAssertEqual(welcome?.title.count, 80)
        XCTAssertEqual(welcome?.message.count, 240)
    }
}
