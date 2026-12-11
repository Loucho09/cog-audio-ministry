import com.android.build.api.dsl.ApplicationBuildType
import java.net.URI

plugins {
    id("com.android.application")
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
}

android {
    namespace = "online.cogaudioministry.app"
    compileSdk = 36
    buildToolsVersion = "36.1.0"

    defaultConfig {
        applicationId = "online.cogaudioministry.app" // Can never change.
        minSdk = 26
        targetSdk = 36
        versionCode = 3
        versionName = "0.3"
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

    buildTypes {
        release {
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

dependencies {
    // Opens the site in the phone's browser without an address bar. Brings androidx.browser and androidx.core.
    implementation("com.google.androidbrowserhelper:androidbrowserhelper:2.8.0")

    // Gets new duties every few hours, when there is internet.
    implementation("androidx.work:work-runtime:2.11.2")

    testImplementation("junit:junit:4.13.2")
}
