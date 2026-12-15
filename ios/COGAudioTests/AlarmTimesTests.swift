import XCTest

// This target compiles COGAudio/Duty/AlarmTimes.swift and Pairing.swift itself (ios/project.yml), so no app is needed to run it.

final class AlarmTimesTests: XCTestCase {
    private let now = Date(timeIntervalSince1970: 1_800_000_000)

    private func duty(_ id: Int64, hours: Double, service: String = "Revival Night", role: String = "Sound") -> Duty {
        Duty(id: id, start: now.addingTimeInterval(hours * 3600), arrive: nil, service: service, duty: role, place: "")
    }

    func testRingsTheChosenTimeBeforeTheStart() {
        let duties = [duty(1, hours: 5)]

        XCTAssertEqual(AlarmTimes(duties: duties, early: .twoHours).next(after: now)?.at, now.addingTimeInterval(3 * 3600))
        XCTAssertEqual(AlarmTimes(duties: duties, early: .oneHour).next(after: now)?.at, now.addingTimeInterval(4 * 3600))
        XCTAssertEqual(AlarmTimes(duties: duties, early: .halfHour).next(after: now)?.at, now.addingTimeInterval(4.5 * 3600))
    }

    func testTwoHoursIsTheStandard() {
        XCTAssertEqual(Early.standard, .twoHours)
    }

    func testPastMomentsNeverRing() {
        let duties = [duty(1, hours: -3), duty(2, hours: 1), duty(3, hours: 6)]
        let rings = AlarmTimes(duties: duties, early: .twoHours).rings(after: now)

        // Duty 1 started; duty 2's moment (1 hour ago) passed.
        XCTAssertEqual(rings.map { $0.duties.map { $0.id } }, [[3]])
    }

    func testSameStartRingsOnce() {
        let duties = [duty(2, hours: 10, role: "Lights"), duty(1, hours: 10), duty(3, hours: 20)]
        let rings = AlarmTimes(duties: duties, early: .twoHours).rings(after: now)

        XCTAssertEqual(rings.count, 2)
        XCTAssertEqual(rings[0].duties.map { $0.id }, [1, 2])
        XCTAssertEqual(rings[0].title, "Revival Night - Sound, Revival Night - Lights")
    }

    func testTheSameDutyTwiceRingsOnce() {
        let rings = AlarmTimes(duties: [duty(1, hours: 10), duty(1, hours: 10)], early: .twoHours).rings(after: now)

        XCTAssertEqual(rings.count, 1)
        XCTAssertEqual(rings[0].duties.count, 1)
    }

    func testOnlyTheNext30Days() {
        let duties = [duty(1, hours: 29 * 24), duty(2, hours: 31 * 24)]
        let rings = AlarmTimes(duties: duties, early: .twoHours).rings(after: now)

        XCTAssertEqual(rings.map { $0.duties[0].id }, [1])
    }

    func testSoonestFirst() {
        let duties = [duty(3, hours: 50), duty(1, hours: 10), duty(2, hours: 30)]
        let rings = AlarmTimes(duties: duties, early: .oneHour).rings(after: now)

        XCTAssertEqual(rings.map { $0.duties[0].id }, [1, 2, 3])
        XCTAssertEqual(rings, rings.sorted { $0.at < $1.at })
    }

    func testNoDutiesNoRing() {
        XCTAssertNil(AlarmTimes(duties: [], early: .twoHours).next(after: now))
    }

    func testReadsTheSiteAnswer() throws {
        let json = """
        {"language":"en","duties":[
          {"id":7,"starts_at":"2027-01-12T19:00:00+08:00","arrive_at":"2027-01-12T18:30:00+08:00","service":"Revival Night","duty":"Sound","place":"COG Dasma"},
          {"id":"bad","starts_at":"nope"}
        ],"latest_version":3,"latest_ios_version":4}
        """
        let list = try XCTUnwrap(DutyList.from(json))

        XCTAssertEqual(list.latestVersion, 4)
        XCTAssertEqual(list.duties.count, 1)
        XCTAssertEqual(list.duties[0].id, 7)
        XCTAssertEqual(list.duties[0].service, "Revival Night")
        // 19:00 in Manila is 11:00 UTC.
        XCTAssertEqual(list.duties[0].start, ISO8601DateFormatter().date(from: "2027-01-12T11:00:00Z"))
    }

    func testOnlyBadDutiesIsABrokenAnswer() {
        XCTAssertNil(DutyList.from("{\"duties\":[{\"id\":0}]}"))
        XCTAssertNil(DutyList.from("<html>wifi login</html>"))
        XCTAssertEqual(DutyList.from("{\"duties\":[]}")?.duties.count, 0)
    }
}

final class PairingTests: XCTestCase {
    func testChallengeIsTheSiteFormat() {
        // RFC 7636, appendix B: the same SHA-256 + base64url as DutyAlarm::challengeOf on the site.
        XCTAssertEqual(Pairing.challenge(for: "dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk"), "E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM")
    }

    func testNewVerifierAndChallengeLookRight() {
        let verifier = Pairing.newVerifier()

        XCTAssertEqual(verifier.count, 43)
        XCTAssertTrue(Pairing.isChallenge(Pairing.challenge(for: verifier)))
        XCTAssertNotEqual(verifier, Pairing.newVerifier())
    }

    func testReadsTheConnectLink() {
        let code = String(repeating: "a1B2", count: 10)

        XCTAssertEqual(Pairing.code(from: URL(string: "cogaudio://connect?code=\(code)")!), code)
        XCTAssertNil(Pairing.code(from: URL(string: "cogaudio://connect?code=short")!))
        XCTAssertNil(Pairing.code(from: URL(string: "https://cogaudioministry.online/connect?code=\(code)")!))
        XCTAssertTrue(Pairing.isAlarmLink(URL(string: "cogaudio://alarm")!))
    }
}

final class RingStyleTests: XCTestCase {
    func testPhonesThatNeverPickedKeepTheFullAlarm() {
        XCTAssertEqual(RingStyle.standard, .alarm)
    }

    /// PhoneStore saves the raw value; renaming one would quietly turn a member's choice back to the default.
    func testSavedValuesStayTheSame() {
        XCTAssertEqual(RingStyle.allCases.map(\.rawValue), ["alarm", "message"])
    }
}
