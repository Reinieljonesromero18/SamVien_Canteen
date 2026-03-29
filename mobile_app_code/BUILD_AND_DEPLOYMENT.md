# Build & Deployment Guide

## 📱 Building APK for Android

### Debug APK (for testing)

```bash
cd samvien_canteen_mobile

# Clean previous build
flutter clean
flutter pub get

# Build Debug APK
flutter build apk --debug

# Location: build/app/outputs/apk/debug/app-debug.apk
```

### Release APK (for production - Google Play Store)

#### Step 1: Generate Signing Key

```bash
cd android/app

# Windows Command Prompt:
keytool -genkey -v -keystore key.jks ^
  -keyalg RSA -keysize 2048 ^
  -validity 10000 -alias samvien

# macOS/Linux:
keytool -genkey -v -keystore key.jks \
  -keyalg RSA -keysize 2048 \
  -validity 10000 -alias samvien
```

When prompted, enter:
```
Keystore password: [Create a strong password]
Key password: [Same as above or different]
First and last name: Your Name
Organization: Your Company Name
City: Your City
State: Your State  
Country code: Your Country Code (e.g., PH for Philippines)
```

#### Step 2: Create key.properties File

Create: `android/app/key.properties`

```properties
storePassword=your_keystore_password
keyPassword=your_key_password
keyAlias=samvien
storeFile=key.jks
```

#### Step 3: Update build.gradle

Edit: `android/app/build.gradle`

Find the `android {` section and add before `buildTypes`:

```gradle
signingConfigs {
    release {
        keyAlias keystoreProperties['keyAlias']
        keyPassword keystoreProperties['keyPassword']
        storeFile keystoreProperties['storeFile'] ? file(keystoreProperties['storeFile']) : null
        storePassword keystoreProperties['storePassword']
    }
}

buildTypes {
    release {
        signingConfig signingConfigs.release
        minifyEnabled true
        useProguard true
    }
}
```

At the very top of the file, add:

```gradle
def keystorePropertiesFile = rootProject.file('key.properties')
def keystoreProperties = new Properties()
if (keystorePropertiesFile.exists()) {
    keystoreProperties.load(new FileInputStream(keystorePropertiesFile))
}
```

#### Step 4: Build Release APK

```bash
cd samvien_canteen_mobile

flutter clean
flutter pub get

flutter build apk --release

# Location: build/app/outputs/apk/release/app-release.apk
```

#### Step 5: Build App Bundle (for Google Play Store)

```bash
flutter build appbundle --release

# Location: build/app/outputs/bundle/release/app-release.aab
```

---

## 🏪 Google Play Store Deployment

### Step 1: Create Google Play Developer Account

1. Go to: https://play.google.com/console
2. Sign in with Google Account
3. Pay $25 one-time registration fee
4. Complete your developer profile

### Step 2: Create New App

1. Click "Create App"
2. Enter app name: `SamVien Canteen`
3. Choose category: `Food & Drink`
4. Select: `App` (not games)
5. Requirements: COPPA compliance (if targeting kids)

### Step 3: Fill Store Details

#### App Title & Icon
- App Name: `SamVien Canteen`
- Short description: `Order food online from SamVien Canteen`
- Full description:
```
SamVien Canteen is your go-to mobile app for ordering delicious food online.

Features:
✓ Browse our menu with hundreds of delicious dishes
✓ Easy online ordering with secure checkout
✓ Real-time order tracking
✓ Secure payment processing
✓ Track your delivery in real-time
✓ View order history
✓ Manage your profile

Download now and enjoy delicious food delivered right to your door!
```

#### Screenshots (min 2, max 8)
- Create 5-6 key feature screenshots
- Dimensions: 1080x1920 pixels recommended
- Include captions with features

#### Feature Graphic
- Dimensions: 1024x500 pixels
- Showcase your app's main feature
- Include app title and tagline

#### Icon
- Size: 512x512 pixels
- PNG format, no transparency

### Step 4: Upload App Bundle

1. Go to `Internal testing` → `Releases`
2. Click `Create new release`
3. Upload: `app-release.aab` file
4. Review app details
5. Save & review

### Step 5: Add Testing Account

1. Go to `Testing` → `Internal testing`
2. Add testers (email addresses)
3. They'll receive invite link
4. Test on actual device before releasing

### Step 6: Content Rating Questionnaire

1. Complete Google Play rating form
2. Answer questions about app content
3. Automatic rating (4+, 12+, 16+, 18+)

### Step 7: Privacy Policy

Add privacy policy URL:
- Create on: https://www.privacypolicygenerator.info/
- Upload to your website
- Add URL in:
  - Play Store: Privacy Policy section
  - app_config.dart (if showing in app)

### Step 8: Target Audience

Select:
- Children: No
- Target age: 3+ (or your preference)
- Content rating: Click "View rating"

### Step 9: Review and Submit

1. Check all sections are complete (green checkmarks)
2. Read all requirements carefully
3. Click "Submit for review"
4. Wait for approval (usually 1-3 hours)

---

## 📊 Release Checklist

Before submitting to Google Play:

- ✅ Test app thoroughly on physical device
- ✅ Update app version (versionCode, versionName)
- ✅ Generate release signing key
- ✅ Create release APK/AAB
- ✅ Test APK on multiple devices
- ✅ Write privacy policy
- ✅ Prepare 5-6 screenshots
- ✅ Create feature graphic (1024x500)
- ✅ Prepare app icon (512x512)
- ✅ Write compelling app description
- ✅ Set target age/rating
- ✅ Complete content rating form
- ✅ Add developer email & website
- ✅ Review all store listing details

---

## 🔄 Updating Your App

### Increment Version

Edit: `android/app/build.gradle`

```gradle
defaultConfig {
    versionCode 2  // Increment this (1, 2, 3, ...)
    versionName "1.1"  // Increment this (1.0 → 1.1)
}
```

### Build New Release

```bash
flutter clean
flutter pub get
flutter build appbundle --release
```

### Upload to Play Console

1. Go to Play Console
2. Select your app
3. Go to `Production` → `Releases`
4. Click `Create new release`
5. Upload new AAB file
6. Review changes
7. Submit for review

---

## 🐛 Deployment Troubleshooting

### APK won't install on device

```bash
# Uninstall previous version
adb uninstall com.samvien.canteen

# Install new APK
adb install build/app/outputs/apk/release/app-release.apk
```

### Build fails with 64-bit error

Update: `android/app/build.gradle`

```gradle
ndk {
    abiFilters 'arm64-v8a', 'armeabi-v7a'
}
```

### Store rejection messages

Common reasons:
- ❌ Broken links in description
- ❌ Images don't match app functionality
- ❌ Privacy policy not accessible
- ❌ Crashes on startup
- ❌ Sign-in doesn't work

Fix and resubmit within 7 days.

### App size too large?

```bash
# Enable minification
flutter build appbundle --release

# Check what's large
flutter analyze
```

---

## 📈 After Release

### Monitor Performance

Google Play Console dashboard shows:
- Downloads by version
- Rating & reviews
- Crashes and ANRs
- Performance metrics

### Common Next Steps

1. ⭐ Respond to user reviews
2. 📊 Monitor crash reports
3. 🔄 Plan update features
4. 🎯 Optimize funnel metrics
5. 💰 Consider monetization

---

## 🚀 Marketing Tips

After launch:

1. **Share with friends** - Ask for reviews
2. **Share on social media** - Post download link
3. **Create landing page** - Simple website with store badge
4. **Ask for reviews** - In-app prompt (after positive experience)
5. **Update regularly** - Fixes and features keep it fresh

---

**Deployment Guide Complete! 🎉**

Your app is ready for the world!
