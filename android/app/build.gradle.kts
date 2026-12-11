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
        versionCode = 1
        versionName = "0.1-proof"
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
}
