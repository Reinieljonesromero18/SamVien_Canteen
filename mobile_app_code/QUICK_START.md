# Quick Start Guide - Flutter Android App

## 🚀 Step-by-Step Setup

### 1. Prerequisites
- Flutter SDK installed (https://flutter.dev/docs/get-started/install)
- Dart SDK (comes with Flutter)
- Android Studio or VS Code with Flutter extension
- Android emulator or physical device
- Your POS system web server running on XAMPP

### 2. Get Your IP Address

**Windows:**
```bash
# Open Command Prompt
ipconfig

# Look for IPv4 Address (e.g., 192.168.1.5)
```

### 3. Update API Configuration

Edit `.env` file:
```env
API_BASE_URL=http://YOUR_IP_ADDRESS/SamVien_Canteen
```

Example:
```env
API_BASE_URL=http://192.168.1.5/SamVien_Canteen
```

### 4. Install Dependencies

```bash
cd samvien_canteen_mobile
flutter pub get
```

### 5. Create Required Folders

```bash
# Create asset folders
mkdir -p assets/images
mkdir -p assets/fonts
mkdir -p assets/icons
```

### 6. Download Fonts

Download Poppins font from Google Fonts:
https://fonts.google.com/specimen/Poppins

Place in: `assets/fonts/poppins/`

### 7. Run the App

**Using Emulator:**
```bash
flutter run
```

**Using Physical Device:**
1. Enable USB debugging on your Android phone
2. Connect via USB
3. Run: `flutter run`

### 8. Hot Reload During Development

While app is running:
- **Hot Reload**: Press `r` in terminal (fast, keeps state)
- **Hot Restart**: Press `R` in terminal (slower, resets state)
- **Stop**: Press `q`

---

## 🧪 Testing the App

### Test Credentials (from your database)

**Admin/Cashier Account:**
```
Email: admin@mail.com
Password: codeastro.com
```

**Customer Account:**
```
Email: anaj@mail.com
Password: (use any test password from database)
```

Or create new test account via Sign Up button.

### Test Features

1. **Login** ✅ Test authentication
2. **Product Browsing** ✅ View products by category
3. **Search** ✅ Search for products
4. **Add to Cart** ✅ Add multiple items
5. **Checkout** ✅ Place order with delivery address
6. **Order Tracking** ✅ View order status
7. **Order History** ✅ View past orders
8. **Profile** ✅ View user profile

---

## 📱 Common Commands

```bash
# Format code
flutter format lib/

# Analyze code
flutter analyze

# Run tests
flutter test

# Build APK (Debug)
flutter build apk --debug

# Build APK (Release)
flutter build apk --release

# Clean build
flutter clean && flutter pub get
```

---

## 🐛 Troubleshooting

### App Crashes on Startup
- Check if API_BASE_URL is correct
- Verify XAMPP server is running
- Check internet connection
- Run: `flutter clean && flutter pub get && flutter run`

### API Connection Failed
- Update API_BASE_URL with correct IP
- Ensure firewall allows connections
- Test API manually with Postman
- Check Android emulator settings (use `10.0.2.2` instead of `localhost`)

### Build Errors
```bash
# Clear cache
flutter clean
rm -rf build/
flutter pub get

# Rebuild
flutter pub run build_runner build
flutter run
```

### Image Not Loading
- Ensure image URLs are complete: `http://xxxx` not just path
- Check network permission in AndroidManifest.xml
- Verify server is serving images correctly

---

## 📂 Project Structure

```
lib/
├── config/           # Configuration & Constants
├── models/           # Data Models
├── services/         # Business Logic
├── providers/        # State Management
├── screens/          # UI Screens
├── widgets/          # Reusable UI Components
├── utils/            # Helper Functions
├── main.dart         # App Entry Point
└── app.dart          # Material App
```

---

## 🔌 API Integration

The app connects to your existing backend via REST API:

```
Your XAMPP Server
├── /api/auth/login          → LoginScreen
├── /api/auth/register       → SignupScreen
├── /api/products/list       → HomeScreen
├── /api/categories/list     → Categories
├── /api/orders/create       → CheckoutScreen
├── /api/orders/list         → OrderHistoryScreen
└── /api/orders/track        → OrderTrackingScreen
```

---

## 🎨 Customization

### Change Colors
Edit: `lib/config/app_constants.dart`
```dart
static const Color primary = Color(0xFF6366F1);  // Change to your brand color
```

### Change Font
Replace Poppins with your preferred font in:
- `assets/fonts/` folder
- `pubspec.yaml` fontFamily
- `lib/config/app_theme.dart`

### Change App Name
Edit AndroidManifest.xml and iOS files

### Add Custom Splash Image
Replace icon in: `assets/images/logo.png`

---

## 📦 Building for Production

### 1. Generate Key Store (Android Signing)
```bash
keytool -genkey -v -keystore ~/key.jks \
  -keyalg RSA -keysize 2048 \
  -validity 10000 -alias samvien
```

### 2. Build Release APK
```bash
flutter build apk --release
```

### 3. Build App Bundle (for Google Play)
```bash
flutter build appbundle --release
```

### 4. Upload to Google Play Store
- Visit https://play.google.com/console
- Create new app
- Upload bundle
- Fill store details
- Submit for review (~1-3 hours)

---

## 🚀 Next Steps

1. **Test** the app thoroughly with all features
2. **Customize** colors, fonts, and branding
3. **Add** your business logo and images
4. **Deploy** via Google Play Store
5. **Release** to customers

---

## 📞 Support

For issues or questions:
1. Check error logs: `flutter logs`
2. Enable debug mode in `.env`
3. Use Postman to test API endpoints
4. Check Flutter documentation: https://flutter.dev/docs

---

**Happy Coding! 🎉**
