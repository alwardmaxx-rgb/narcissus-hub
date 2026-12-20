import java.util.Properties

plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

val baseUrl = (project.findProperty("staffBaseUrl") as String? ?: "https://narcissussanaa.net").trimEnd('/')

// Release signing: keystore.properties next to this project (never committed), or the CI's environment.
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
    compileSdk = 35

    defaultConfig {
        applicationId = "net.narcissussanaa.staff"
        minSdk = 24
        targetSdk = 34
        versionCode = 1
        versionName = "1.0"
        buildConfigField("String", "BASE_URL", "\"$baseUrl\"")
        manifestPlaceholders["cleartext"] = baseUrl.startsWith("http://").toString()
    }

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
            isMinifyEnabled = true
            isShrinkResources = true
            proguardFiles(getDefaultProguardFile("proguard-android-optimize.txt"), "proguard-rules.pro")
            if (hasSigning) signingConfig = signingConfigs.getByName("release")
        }
    }

    buildFeatures { buildConfig = true }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
    kotlinOptions { jvmTarget = "17" }
}

dependencies {
    implementation("androidx.core:core-ktx:1.13.1")
    implementation("androidx.swiperefreshlayout:swiperefreshlayout:1.1.0")
}
