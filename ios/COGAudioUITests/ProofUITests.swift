import XCTest

/// Run on a simulator by GitHub's Mac (.github/workflows/ios.yml). Screenshots are kept in the test result so the owner can see them.
final class ProofUITests: XCTestCase {
    override func setUp() {
        continueAfterFailure = false
    }

    func testSiteOpensOnLogin() {
        let app = XCUIApplication()
        app.launch()

        let web = app.webViews.firstMatch
        XCTAssertTrue(web.waitForExistence(timeout: 30), "The site did not open")
        // The login page has an email field.
        XCTAssertTrue(web.textFields.firstMatch.waitForExistence(timeout: 30), "The login page did not load")
        keep("login page")
    }

    func testAlarmScreenSetsTestAlarm() throws {
        let app = XCUIApplication()
        app.launchArguments = ["-open-alarm"]
        app.launch()

        let test = app.buttons["alarm-test"]
        XCTAssertTrue(test.waitForExistence(timeout: 15), "The alarm screen did not open")
        keep("alarm screen")
        test.tap()

        // Apple asks once whether the app may set alarms.
        let springboard = XCUIApplication(bundleIdentifier: "com.apple.springboard")
        let allow = springboard.buttons["Allow"]
        if allow.waitForExistence(timeout: 10) {
            keep("alarm permission")
            allow.tap()
        }

        // The answer shows under the button, which can sit at the bottom edge now that "How it rings" is above it.
        app.swipeUp()
        let status = app.staticTexts["alarm-test-status"]
        XCTAssertTrue(status.waitForExistence(timeout: 15), "No answer after Test the alarm")
        XCTAssertTrue(status.label.hasPrefix("Rings in"), "The test alarm was not set: \(status.label)")
        keep("alarm set")

        // Let it ring and take a picture of what the phone shows.
        sleep(20)
        keep("alarm ringing")
    }

    private func keep(_ name: String) {
        let shot = XCTAttachment(screenshot: XCUIScreen.main.screenshot())
        shot.name = name
        shot.lifetime = .keepAlways
        add(shot)
    }
}
