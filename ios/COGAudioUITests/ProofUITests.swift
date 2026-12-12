import XCTest

/// Slice 1 proof, run on a simulator by GitHub's Mac (.github/workflows/ios.yml).
/// Screenshots are kept in the test result so the owner can see them.
final class ProofUITests: XCTestCase {
    override func setUp() {
        continueAfterFailure = false
    }

    func testSiteOpensOnLogin() {
        let app = XCUIApplication()
        app.launchArguments = ["-proof"]
        app.launch()

        let web = app.webViews.firstMatch
        XCTAssertTrue(web.waitForExistence(timeout: 30), "The site did not open")
        // The login page has an email field.
        XCTAssertTrue(web.textFields.firstMatch.waitForExistence(timeout: 30), "The login page did not load")
        keep("login page")
    }

    func testAlarmCanBeSet() throws {
        let app = XCUIApplication()
        app.launchArguments = ["-proof"]
        app.launch()

        let springboard = XCUIApplication(bundleIdentifier: "com.apple.springboard")
        app.buttons["proof-test-alarm"].tap()

        // Apple asks once whether the app may set alarms.
        let allow = springboard.buttons["Allow"]
        if allow.waitForExistence(timeout: 10) {
            keep("alarm permission")
            allow.tap()
        }

        let status = app.staticTexts["proof-status"]
        let set = NSPredicate(format: "label BEGINSWITH 'Alarm: set'")
        expectation(for: set, evaluatedWith: status)
        waitForExpectations(timeout: 15)
        keep("alarm set")

        // Let it ring and take a picture of what the phone shows.
        sleep(30)
        keep("alarm ringing")
    }

    private func keep(_ name: String) {
        let shot = XCTAttachment(screenshot: XCUIScreen.main.screenshot())
        shot.name = name
        shot.lifetime = .keepAlways
        add(shot)
    }
}
