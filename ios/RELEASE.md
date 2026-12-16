# Releasing the iPhone app (Ad Hoc)

For the owner. Plan and rules: `brain/Features/iphone-app.md`. The app goes to registered iPhones only (up to 100 a year), with one install link. No App Store, no Apple review.

You need no Mac: GitHub's Mac builds and signs it (`.github/workflows/ios-adhoc.yml`). Commands below are PowerShell on Windows. `openssl` comes with Git for Windows: run them in **Git Bash**, or use the full path `C:\Program Files\Git\usr\bin\openssl.exe`.

## One time

**1. Apple Developer Program.** Join at developer.apple.com with an Apple ID that has two-factor sign-in ($99 a year, ID check). Individual is enough. If it lapses, the app stops opening on members' iPhones.

**2. Collect the iPhones.** Each member's iPhone device ID (UDID): plug the iPhone into a computer with iTunes (Windows) or Finder (Mac), and click the serial number until it shows "UDID". Add each one in your Apple account: Certificates, Identifiers & Profiles > Devices.

**3. Register the app.** Identifiers > + > App IDs > App: description `COG Audio`, Bundle ID (explicit) `online.cogaudioministry.app`. No extra capabilities.

**4. Signing certificate.** Make a key and a request (keep `cog-ios.key` safe, never in the repo):
```
openssl genrsa -out cog-ios.key 2048
openssl req -new -key cog-ios.key -out cog-ios.csr -subj "/CN=COG Audio Ministry"
```
Certificates > + > **Apple Distribution**, upload `cog-ios.csr`, download `distribution.cer`. Then make the `.p12` (it asks for a password: use a long one and keep it in your password manager):
```
openssl x509 -inform DER -in distribution.cer -out distribution.pem
openssl pkcs12 -export -legacy -inkey cog-ios.key -in distribution.pem -out cog-ios.p12
```
(If `-legacy` is refused, run it without `-legacy`.)

**5. Ad Hoc profile.** Profiles > + > **Ad Hoc**, App ID `online.cogaudioministry.app`, the certificate from step 4, tick every iPhone. Name it `COG Audio Ad Hoc`. Download the `.mobileprovision`.

**6. GitHub secrets.** GitHub > the repo > Settings > Secrets and variables > Actions > New repository secret. Make the base64 text in PowerShell:
```powershell
[Convert]::ToBase64String([IO.File]::ReadAllBytes("cog-ios.p12")) | Set-Clipboard
```
| Secret | Value |
|---|---|
| `IOS_CERT_P12_BASE64` | base64 of `cog-ios.p12` |
| `IOS_CERT_PASSWORD` | the `.p12` password |
| `IOS_PROFILE_BASE64` | base64 of the `.mobileprovision` |
| `IOS_TEAM_ID` | Team ID (Apple account > Membership details, 10 letters and digits) |

Keep backups of `cog-ios.key`, `cog-ios.p12` and the password in two places. Never in the repo, the server or chat.

## Each release

1. Decide where the files go. They must open over https without signing in, for example a GitHub release (this repo is public) or the photo bucket on Laravel Cloud. I could not check that iPhones install from GitHub release links; if the install button does nothing, use the photo bucket.
2. Actions > **iPhone app: signed build** > Run workflow:
   - Build number: 1 higher than the last iPhone build (the first is `1`).
   - Version name: like `0.1`.
   - ipa_url: the https address where you will put `COGAudio.ipa`.
3. When it is green, download `cog-audio-iphone-<build>` from the run. It has `COGAudio.ipa` and `manifest.plist`.
4. Put `COGAudio.ipa` at the ipa_url, and `manifest.plist` next to it (also https).
5. Site: Admin > Setup > App versions > iPhone: latest build = the build number, name = the version name, download link = the `manifest.plist` address. Save.
6. On a registered iPhone, open the site in Safari, go to Settings > The COG Audio app and tap "Install the newest app". An iPhone that is not in the profile cannot install it.

**New iPhone?** Add its UDID (step 2), edit the Ad Hoc profile to tick it, download it again, update `IOS_PROFILE_BASE64`, and run a new build with the next build number.
