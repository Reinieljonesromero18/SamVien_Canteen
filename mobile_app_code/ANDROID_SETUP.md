# Android Setup & Configuration

## 🏗️ Project Structure for Android

### Android Manifest Update

Edit: `android/app/src/main/AndroidManifest.xml`

```xml
<?xml version="1.0" encoding="utf-8"?>
<manifest xmlns:android="http://schemas.android.com/apk/res/android"
    package="com.samvien.canteen">

    <!-- Required Permissions -->
    <uses-permission android:name="android.permission.INTERNET" />
    <uses-permission android:name="android.permission.ACCESS_NETWORK_STATE" />
    <uses-permission android:name="android.permission.CAMERA" />
    <uses-permission android:name="android.permission.READ_EXTERNAL_STORAGE" />
    <uses-permission android:name="android.permission.WRITE_EXTERNAL_STORAGE" />
    
    <!-- Optional: For push notifications -->
    <uses-permission android:name="com.google.android.c2dm.permission.RECEIVE" />

    <application
        android:label="SamVien Canteen"
        android:icon="@mipmap/ic_launcher"
        android:roundIcon="@mipmap/ic_launcher_round"
        android:usesCleartextTraffic="true">

        <activity
            android:name=".MainActivity"
            android:launchMode="singleTop"
            android:theme="@style/LaunchTheme"
            android:configChanges="orientation|keyboardHidden|keyboard|screenSize|smallestScreenSize|locale|layoutDirection|fontScale|screenLayout|density|uiMode"
            android:hardwareAccelerated="true"
            android:windowSoftInputMode="adjustResize">

            <intent-filter>
                <action android:name="android.intent.action.MAIN" />
                <category android:name="android.intent.category.LAUNCHER" />
            </intent-filter>

        </activity>

        <!-- Required for push notifications -->
        <service
            android:name="com.google.firebase.messaging.FirebaseMessagingService"
            android:exported="false">
            <intent-filter>
                <action android:name="com.google.firebase.MESSAGING_EVENT" />
            </intent-filter>
        </service>

        <meta-data
            android:name="flutterEmbedding"
            android:value="2" />

    </application>

</manifest>
```

---

## 🔧 Build Gradle Configuration

Edit: `android/app/build.gradle`

```gradle
def localProperties = new Properties()
def localPropertiesFile = rootProject.file('local.properties')
if (localPropertiesFile.exists()) {
    localPropertiesFile.withReader('UTF-8') { reader ->
        localProperties.load(reader)
    }
}

def flutterRoot = localProperties.getProperty('flutter.sdk')
if (flutterRoot == null) {
    throw new GradleException("Flutter SDK not found. Define location with flutter.sdk in the local.properties file.")
}

def flutterVersionCode = localProperties.getProperty('flutter.versionCode')
if (flutterVersionCode == null) {
    flutterVersionCode = '1'
}

def flutterVersionName = localProperties.getProperty('flutter.versionName')
if (flutterVersionName == null) {
    flutterVersionName = '1.0'
}

apply plugin: 'com.android.application'
apply plugin: 'kotlin-android'
apply from: "$flutterRoot/packages/flutter_tools/gradle/flutter.gradle"
apply plugin: 'com.google.gms.google-services'

android {
    compileSdkVersion flutter.compileSdkVersion

    ndkVersion flutter.ndkVersion

    compileOptions {
        sourceCompatibility JavaVersion.VERSION_1_8
        targetCompatibility JavaVersion.VERSION_1_8
    }

    kotlinOptions {
        jvmTarget = '1.8'
    }

    sourceSets {
        main.java.srcDirs += 'src/main/kotlin'
    }

    defaultConfig {
        applicationId "com.samvien.canteen"
        minSdkVersion 24  // Required for Flutter
        targetSdkVersion flutter.targetSdkVersion
        versionCode flutterVersionCode.toInteger()
        versionName flutterVersionName
    }

    buildTypes {
        release {
            signingConfig signingConfigs.debug
            minifyEnabled true
            useProguard true
            proguardFiles getDefaultProguardFile('proguard-android.txt'), 'proguard-rules.pro'
        }
    }
}

flutter {
    source '../..'
}

dependencies {
    implementation 'com.google.firebase:firebase-messaging:23.0.0'
}
```

---

## 🔐 Signing Configuration for Release Build

Create: `android/app/key.properties`

```properties
storePassword=your_password_here
keyPassword=your_password_here
keyAlias=samvien
storeFile=../key.jks
```

### Generate Signing Key

```bash
# On Windows (Command Prompt)
cd android/app

keytool -genkey -v -keystore key.jks ^
  -keyalg RSA -keysize 2048 ^
  -validity 10000 -alias samvien

# Answer the prompts:
# Keystore password: [Enter password]
# Key password: [Enter password]
# First and last name: [Enter your name]
# Organization: [Your company]
# Organization unit: [Your unit]
# City: [Your city]
# State: [Your state]
# Country code: [Your country code]
# Is this correct? [yes]
```

---

## 🌐 Allow Cleartext Traffic (for HTTP API, not HTTPS)

Create: `android/app/src/debug/AndroidManifest.xml`

```xml
<?xml version="1.0" encoding="utf-8"?>
<manifest xmlns:android="http://schemas.android.com/apk/res/android"
    package="com.samvien.canteen">

    <application
        android:usesCleartextTraffic="true">
    </application>

</manifest>
```

---

## 🖼️ App Icons & Splash

### Replace Icons

1. Generate icons at: https://appicon.co/
2. Download Android pack
3. Extract to `android/app/src/main/res/`

Structure should be:
```
android/app/src/main/res/
├── mipmap-hdpi/
│   ├── ic_launcher.png
│   └── ic_launcher_round.png
├── mipmap-mdpi/
├── mipmap-xhdpi/
├── mipmap-xxhdpi/
└── mipmap-xxxhdpi/
```

### Update Launcher Icon

Edit: `android/app/src/main/AndroidManifest.xml`

```xml
<application
    android:icon="@mipmap/ic_launcher"
    android:roundIcon="@mipmap/ic_launcher_round">
```

---

## 🎨 Proguard Rules for Release Build

Create: `android/app/proguard-rules.pro`

```proguard
# Keep Flutter's classes
-keep class io.flutter.** { *; }
-keep class com.google.android.material.** { *; }

# Keep models and services
-keep class com.samvien.canteen.models.** { *; }
-keep class com.samvien.canteen.services.** { *; }

# Keep Dio
-keep class io.dio.** { *; }

# Keep JSON serialization
-keep class com.google.gson.** { *; }
-keepclassmembers class * {
    @com.google.gson.annotations.SerializedName <fields>;
}

# Keep Provider
-keep class com.google.android.material.** { *; }

# Disable obfuscation for easier debugging
-dontobfuscate
```

---

## ⚙️ Gradle Properties

Edit: `android/gradle.properties`

```properties
org.gradle.jvmargs=-Xmx1536M
android.useAndroidX=true
android.enableJetifier=true
android.enableR8=true

# For API calls over HTTP (development only)
android.usesCleartextTraffic=true
```

---

## 🚀 Running on Virtual Device

### Start Emulator

```bash
# List available devices
flutter devices

# Run on emulator
flutter run

# Run with specific device
flutter run -d emulator-5554
```

### USB Device Debugging

```bash
# Enable USB Debugging on Android phone:
# Settings → Developer Options → USB Debugging

# List devices
flutter devices

# Run on device
flutter run -d device_id
```

---

## 🔍 Troubleshooting

### API calls not working on Emulator?

Android emulator uses `10.0.2.2` instead of `localhost`:

```dart
// In app_config.dart
const String API_BASE_URL = 'http://10.0.2.2/SamVien_Canteen';  // For Emulator
// or
const String API_BASE_URL = 'http://192.168.1.5/SamVien_Canteen';  // For Real Device
```

Better: Use environment variable from `.env`

### Build fails with "SDK not found"

```bash
flutter doctor -v
flutter config --android-sdk /path/to/android/sdk
```

### APK size too large?

Enable minification in `android/app/build.gradle`:

```gradle
buildTypes {
    release {
        minifyEnabled true
        useProguard true
    }
}
```

### Cleartext Traffic Error?

Add to `android/app/src/debug/AndroidManifest.xml`:

```xml
<application android:usesCleartextTraffic="true">
```

---

## ✅ Pre-Build Checklist

Before building APK/Release:

- ✅ Update app version in `android/app/build.gradle`
- ✅ Generate signing key (`key.jks`)
- ✅ Update `android/app/key.properties` with passwords
- ✅ Replace app icons in `android/app/src/main/res/`
- ✅ Update `AndroidManifest.xml` with correct package name
- ✅ Update app name in `strings.xml`
- ✅ Verify API base URL works
- ✅ Test app on physical device
- ✅ Update `versionCode` and `versionName`

---

**Android Setup Complete! 🎉**
