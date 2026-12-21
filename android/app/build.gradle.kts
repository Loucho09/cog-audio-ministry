import com.android.build.api.dsl.ApplicationBuildType
import java.net.URI
import java.util.Properties

plugins {
    id("com.android.application")
}

/**
 * Release signing. The key and its passwords stay outside this repo (see android/RELEASE.md).
 * 1. A keystore.properties file: its path in env COG_KEYSTORE_PROPERTIES, else android/keystore.properties (git-ignored).
 *    Keys: storeFile (relative paths start at that file's folder), storePassword, keyAlias, keyPassword.
 * 2. Or env vars: COG_KEYSTORE_FILE, COG_KEYSTORE_PASSWORD, COG_KEY_ALIAS, COG_KEY_PASSWORD.
 * Nothing set: the release build is unsigned, as before (lint and tests still work). Passwords are never printed.
 */
class ReleaseKey(val storeFile: File, val storePassword: String, val keyAlias: String, val keyPassword: String)

fun findReleaseKey(): Pair<ReleaseKey?, String> {
    val named = System.getenv("COG_KEYSTORE_PROPERTIES")?.takeIf { it.isNotBlank() }
    val propsFile = if (named != null) file(named) else rootProject.file("keystore.properties")
    val values = mutableMapOf<String, String>()
    var folder = rootProject.projectDir
    var from = "env vars"
    if (propsFile.isFile) {
        val props = Properties()
        propsFile.inputStream().use { props.load(it) }
        props.stringPropertyNames().forEach { values[it] = props.getProperty(it).trim() }
        folder = propsFile.absoluteFile.parentFile
        from = propsFile.absolutePath
    } else if (named != null) {
        return null to "COG_KEYSTORE_PROPERTIES points to a file that does not exist: $named"
    } else {
        mapOf(
            "storeFile" to "COG_KEYSTORE_FILE",
            "storePassword" to "COG_KEYSTORE_PASSWORD",
            "keyAlias" to "COG_KEY_ALIAS",
            "keyPassword" to "COG_KEY_PASSWORD",
        ).forEach { (key, env) -> System.getenv(env)?.takeIf { it.isNotBlank() }?.let { values[key] = it } }
    }
    if (values.isEmpty()) return null to ""
    val missing = listOf("storeFile", "storePassword", "keyAlias", "keyPassword").filter { values[it].isNullOrBlank() }
    if (missing.isNotEmpty()) return null to "Release signing ($from) is missing: ${missing.joinToString()}"
    val store = File(values.getValue("storeFile")).let { if (it.isAbsolute) it else File(folder, it.path) }
    if (!store.isFile) return null to "Release signing ($from): the key file does not exist: ${store.absolutePath}"
    return ReleaseKey(store, values.getValue("storePassword"), values.getValue("keyAlias"), values.getValue("keyPassword")) to from
}

val (releaseKey, releaseKeyNote) = findReleaseKey()
val buildsRelease = gradle.startParameter.taskNames.any { it.contains("Release", ignoreCase = true) }
if (releaseKey == null && releaseKeyNote.isNotEmpty() && buildsRelease) {
    // A half-made setup must not quietly give an unsigned file.
    throw GradleException(releaseKeyNote)
}
if (buildsRelease) {
    logger.lifecycle(
        if (releaseKey != null) "Release build: signed with key \"${releaseKey.keyAlias}\" from $releaseKeyNote"
        else "Release build: UNSIGNED (no signing key set up). Phones cannot install it. See android/RELEASE.md",
    )
}

/** The site this build opens. The site must name this app in /.well-known/assetlinks.json, or the address bar shows. */
fun ApplicationBuildType.site(origin: String) {
    manifestPlaceholders["siteStartUrl"] = "$origin/login"
    manifestPlaceholders["siteScheme"] = URI(origin).scheme
    manifestPlaceholders["siteHost"] = URI(origin).host
    resValue("string", "site_origin", origin)
    resValue(
        "string",
        "asset_statements",
        """[{\"relation\":[\"delegate_permission/common.handle_all_urls\"],\"target\":{\"namespace\":\"web\",\"site\":\"$origin\"}}]""",
    )
    // "Share to COG Audio": the same share_target as public/app.webmanifest, with the full address (brain/Features/mixer-song-sources.md).
    resValue(
        "string",
        "share_target",
        """{\"action\":\"$origin/training/simulator/share\",\"method\":\"POST\",\"enctype\":\"multipart/form-data\",""" +
            """\"params\":{\"files\":[{\"name\":\"song\",\"accept\":[\"audio/*\",\".mp3\",\".m4a\",\".wav\",\".aac\",\".ogg\"]}]}}""",
    )
}

android {
    namespace = "online.cogaudioministry.app"
    compileSdk = 36
    buildToolsVersion = "36.1.0"

    defaultConfig {
        applicationId = "online.cogaudioministry.app" // Can never change.
        minSdk = 26
        targetSdk = 36
        versionCode = 5
        versionName = "0.5"
    }

    // The libraries bring texts in many languages. This app has two; "fil" is Android's name for Tagalog.
    androidResources {
        localeFilters += listOf("en", "fil")
    }

    // Both languages in every download: the site decides which one, not the phone.
    bundle {
        language {
            enableSplit = false
        }
    }

    buildFeatures {
        resValues = true
    }

    signingConfigs {
        releaseKey?.let { key ->
            create("release") {
                storeFile = key.storeFile
                storePassword = key.storePassword
                keyAlias = key.keyAlias
                keyPassword = key.keyPassword
            }
        }
    }

    buildTypes {
        release {
            if (releaseKey != null) signingConfig = signingConfigs.getByName("release")
            site("https://cogaudioministry.online")
            isMinifyEnabled = false
        }
        debug {
            site("http://localhost:8000")
        }
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
}

// Prints the version, so ANDROID_VERSION on the site gets the right number: .\gradlew.bat -q printVersion
val appVersionCode = android.defaultConfig.versionCode
val appVersionName = android.defaultConfig.versionName
tasks.register("printVersion") {
    doLast { println("versionCode=$appVersionCode versionName=$appVersionName") }
}

dependencies {
    // Opens the site in the phone's browser without an address bar. Brings androidx.browser and androidx.core.
    implementation("com.google.androidbrowserhelper:androidbrowserhelper:2.8.0")

    // Gets new duties every few hours, when there is internet.
    implementation("androidx.work:work-runtime:2.11.2")

    // Church arrival alerts: Android watches the church areas itself, also while the app is closed (geofencing).
    implementation("com.google.android.gms:play-services-location:21.3.0")

    testImplementation("junit:junit:4.13.2")
}
