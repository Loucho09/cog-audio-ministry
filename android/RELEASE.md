# Releasing the Android app

For the owner. Plan and rules: `brain/Features/android-app.md`. Site settings: `DEPLOY.md` "Android app".

All commands are PowerShell, run from the `android` folder. Start every window with:

```powershell
$env:JAVA_HOME = 'C:\Program Files\Android\Android Studio\jbr'
$env:ANDROID_HOME = "$env:LOCALAPPDATA\Android\Sdk"
```

## One time: the signing key

Android only installs an update when it is signed with the same key as the app on the phone. Make the key once and keep it for the life of the app.

**1. Make the key.** It asks for a password: use a long one (20+ characters) and write it in your password manager. For "first and last name" you can type `COG Audio Ministry`.

```powershell
New-Item -ItemType Directory -Force "$HOME\cog-audio-signing" | Out-Null
& "$env:JAVA_HOME\bin\keytool.exe" -genkeypair -v -keystore "$HOME\cog-audio-signing\cog-audio-release.jks" -storetype PKCS12 -alias cog-audio -keyalg RSA -keysize 4096 -validity 10000
```

**2. Tell the build where it is.** Make `$HOME\cog-audio-signing\keystore.properties` (not in the repo) with these 4 lines. The key has one password, so it is written twice.

```
storeFile=cog-audio-release.jks
storePassword=<the password>
keyAlias=cog-audio
keyPassword=<the password>
```

Each time you build a release, point to it first:

```powershell
$env:COG_KEYSTORE_PROPERTIES = "$HOME\cog-audio-signing\keystore.properties"
```

Other ways (both work): put `keystore.properties` in this `android` folder (git ignores it), or set `COG_KEYSTORE_FILE`, `COG_KEYSTORE_PASSWORD`, `COG_KEY_ALIAS`, `COG_KEY_PASSWORD` instead of the file. With nothing set, the release build is unsigned and says so. A half-made setup stops the release build with a message that names what is missing. Passwords are never printed.

**3. Keep two backups** of the `.jks` file and the password, each in a different place, for example an encrypted USB stick at home and your password manager (it can hold files). Keep the password apart from the file where you can.
- Never in this repo, never on the server or Laravel Cloud, never in email or chat.
- If the key is lost or leaks: phones refuse every update. Every member must uninstall the app, install the new one (signed with a new key) and connect the alarm again. Then `ANDROID_CERT_SHA256` must change too.

**4. Print the fingerprint** (it asks for the password). Copy the value after `SHA256:`: 32 pairs with colons, like `AB:12:...`. The fingerprint is public, not a secret.

```powershell
& "$env:JAVA_HOME\bin\keytool.exe" -list -v -keystore "$HOME\cog-audio-signing\cog-audio-release.jks" -alias cog-audio | Select-String 'SHA256:'
```

**5. Give it to the site.** On Laravel Cloud set `ANDROID_CERT_SHA256` to that value and deploy. Then open `https://cogaudioministry.online/.well-known/assetlinks.json`: it must show the same value. "Not found" means it is empty or not written right. Without this file the app shows an address bar.

## Google developer verification

What we know (read 2026-12-11, see the feature note):
- Google checks who made an Android app, also for apps not on Google Play. It starts worldwide from January 2027, in stages. No date is published for the Philippines, so register the app before giving it out.
- Free "limited distribution" account: up to 50 phones, no ID check. Each phone is approved by a link or QR code.
- More than 50 phones: the full account, $25 once and an ID check.
- You decide which one after counting the Android phones (50 or fewer).
- How to sign up, what registering the app needs (the package name is `online.cogaudioministry.app`) and how phones are approved: check on Google's site (developer.android.com).

## Each release

**1. Raise the version** in `app/build.gradle.kts`: `versionCode` + 1 (never lower, never reused) and a new `versionName` (for example `0.4`).

**2. Run the checks.** Both must end with `BUILD SUCCESSFUL`; lint must show 0 errors (warnings are fine).

```powershell
.\gradlew.bat testDebugUnitTest
```

```powershell
.\gradlew.bat lintRelease
```

**3. Build the signed file.** The output must say `Release build: signed with key "cog-audio"`. The file is `app\build\outputs\apk\release\app-release.apk`. If you only get `app-release-unsigned.apk`, the key was not found: do step 2 of "One time" again.

```powershell
$env:COG_KEYSTORE_PROPERTIES = "$HOME\cog-audio-signing\keystore.properties"
.\gradlew.bat assembleRelease
```

**4. Check the signature.** It must say `Verifies`. The `SHA-256 digest` line is the same fingerprint as above, only in small letters without colons.

```powershell
& "$env:ANDROID_HOME\build-tools\36.1.0\apksigner.bat" verify --print-certs app\build\outputs\apk\release\app-release.apk
```

**5. Note the version number** for the site:

```powershell
.\gradlew.bat -q printVersion
```

**6. Put the file online** under its own name per version, like `cog-audio-4.apk` (the number is the versionCode), so no phone gets an old copy from a cache. It must open over `https` without signing in. You pick the place:

| Place | Good | Not so good |
|---|---|---|
| The photo bucket on Laravel Cloud (recommended) | Already public and https. Survives deploys. No deploy needed. Keeps the repo small. | Paid by usage (about 4 MB per download, see `SPENDING-LIMITS.md`). How to upload a file to it: check in the Laravel Cloud dashboard. |
| The site's `public` folder | Same address as the site. | Laravel Cloud starts each deploy with an empty disk, so the file must be committed to git: every version stays in the repo forever. A deploy per release. |
| A GitHub release | Free, keeps old versions. | Only works if the repo is public. A private repo's files need a sign-in. |

**7. Test the address** on a phone: open it in Chrome; it must download the file.

**8. Tell the site**, on Laravel Cloud, in this order (one deploy for both is fine, as long as the file is already online):
1. `ANDROID_DOWNLOAD_URL` = the https address of the file.
2. `ANDROID_VERSION` = the versionCode from step 5. Last, because a higher number makes every connected app say "There is a newer version".

**How members get it:** the app asks the site for duties when the alarm screen opens and about every 4 hours. If `ANDROID_VERSION` is higher than its own, it shows "There is a newer version" with a button to the site's Settings. There they tap "Download the newest app" and open the file. The alarm stays connected. New members find the install steps under Settings > "This phone" (Android phones only, not admins).

## First test on real phones

Before giving it out, test on at least one Samsung and one of Xiaomi/Redmi/POCO, Oppo/Realme or vivo. Use the signed file from the real https address.

For each phone:
- [ ] Install by the link from Settings > "This phone". Allow Chrome to install apps when asked. If Google Play Protect warns, note the exact words.
- [ ] The app opens the site without an address bar. Sign in.
- [ ] Turn the alarm on, connect. The alarm screen shows the next alarm.
- [ ] "Test the alarm", phone locked: full screen, Stop works.
- [ ] Same with the phone on silent, then with vibrate only.
- [ ] Battery: tap "Not ringing? Let the app run in the background" in the app. Set battery to "No restrictions" / "Unrestricted", and allow autostart / auto launch / background activity if the phone has it. The names differ per brand and Android version.
  - Samsung: also check that COG Audio is not in "Sleeping apps" or "Deep sleeping apps".
  - Xiaomi/Redmi/POCO: "Autostart" on and battery saver "No restrictions".
  - Oppo/Realme: auto launch and background activity allowed.
  - vivo: background power use allowed (high).
  - Others: look for battery, autostart or background settings for the app.
- [ ] Real duty overnight: accept a duty, leave the phone locked overnight, not charging, as a member would. It must ring at the chosen time.
- [ ] Restart the phone, do not open the app. A test duty still rings.
- [ ] Airplane mode, then wait for a duty alarm. It must ring.
- [ ] A duty that was swapped or declined stays quiet (with internet).
- [ ] A new version: install a higher versionCode over it. Alarm stays on.

When something fails, note: phone brand and model, Android version, the battery setting, what you did, the time it should ring and what happened (no sound, late, only a banner). Then tell the developer.

**If a member's alarm does not ring:** open the app, check the alarm is On and the next alarm is shown, tap "Not ringing? Let the app run in the background" and set the battery as above, raise the alarm volume, check Do Not Disturb is not set to total silence, and tap "Test the alarm". The phone message and email still come as before.

## Updating and rolling back

- Always sign with the same key. A different key: phones refuse the update.
- `versionCode` only goes up. Android does not install a lower number over a higher one.
- A bad version: set `ANDROID_VERSION` back to the last good number and `ANDROID_DOWNLOAD_URL` to that older file, then deploy. No new phone gets the bad one and the "newer version" notice stops. Phones that already have it keep it until the next fix.
- The fix is a new version with a higher versionCode (rebuild the last good code with a new number if needed), given out as usual.
- Uninstalling the app removes the connection and the alarms on that phone. The member installs again and connects again. Uninstall only when Android refuses an update.
- To stop giving out the app: empty both `ANDROID_DOWNLOAD_URL` and `ANDROID_VERSION`. Connected phones keep ringing.
