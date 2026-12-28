import java.util.Base64
import java.util.Properties

plugins {
    id("com.android.application")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

// The same --dart-define=BASE_URL=… the Dart code reads (lib/core/config.dart), for the alerts service.
val dartDefines = (project.findProperty("dart-defines") as String? ?: "").split(",").filter { it.isNotBlank() }
    .map { String(Base64.getDecoder().decode(it)) }.associate { it.substringBefore("=") to it.substringAfter("=") }
val baseUrl = (dartDefines["BASE_URL"] ?: "https://narcissussanaa.net").trimEnd('/')

// Release signing: keystore.properties in android/ (never committed), or the CI's environment.
val signing = Properties().apply {
    val f = rootProject.file("keystore.properties")
    if (f.exists()) f.inputStream().use { load(it) }
    System.getenv("STAFF_KEYSTORE_FILE")?.let { setProperty("storeFile", it) }
    System.getenv("STAFF_KEYSTORE_PASSWORD")?.let { setProperty("storePassword", it) }
    System.getenv("STAFF_KEY_ALIAS")?.let { setProperty("keyAlias", it) }
    System.getenv("STAFF_KEY_PASSWORD")?.let { setProperty("keyPassword", it) }
}
val hasSigning = listOf("storeFile", "storePassword", "keyAlias", "keyPassword").all { !signing.getProperty(it).isNullOrBlank() }

android {
    namespace = "net.narcissussanaa.staff"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    defaultConfig {
        // The same id as the first app (apps/staff-android), so this one updates it in place.
        applicationId = "net.narcissussanaa.staff"
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
        buildConfigField("String", "BASE_URL", "\"$baseUrl\"")
        manifestPlaceholders["cleartext"] = baseUrl.startsWith("http://").toString()
    }

    buildFeatures { buildConfig = true }

    signingConfigs {
        if (hasSigning) {
            create("release") {
                storeFile = file(signing.getProperty("storeFile"))
                storePassword = signing.getProperty("storePassword")
                keyAlias = signing.getProperty("keyAlias")
                keyPassword = signing.getProperty("keyPassword")
            }
        }
    }

    buildTypes {
        release {
            // Without a key it is signed with the debug key: installs, but cannot update an app signed differently.
            signingConfig = signingConfigs.getByName(if (hasSigning) "release" else "debug")
        }
    }
}

kotlin {
    compilerOptions {
        jvmTarget = org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17
    }
}

flutter {
    source = "../.."
}
