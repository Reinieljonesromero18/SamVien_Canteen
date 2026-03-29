# Implementation & Verification Checklist

Use this checklist to verify your Flutter mobile app is properly set up and ready for testing.

---

## 📋 Pre-Setup Verification

### System Requirements
- [ ] Flutter 3.0+ installed (`flutter --version`)
- [ ] Dart 3.0+ installed (`dart --version`)
- [ ] Android SDK installed (API 24 or higher)
- [ ] Java installed (`java -version`)
- [ ] Git installed (`git --version`)
- [ ] Code editor (VS Code or Android Studio)

### XAMPP Backend Ready
- [ ] XAMPP running on your computer
- [ ] MySQL server running (`localhost:3306`)
- [ ] Apache web server running (port 80)
- [ ] PHP 7.4+ configured
- [ ] SamVien application accessible (`http://localhost/SamVien_Canteen`)
- [ ] Database `rposystem` exists with tables

---

## 📁 Project Structure Verification

### Root Project Files
- [ ] `pubspec.yaml` exists (with all dependencies)
- [ ] `.env` file created (with API_BASE_URL set)
- [ ] `.env.example` as reference
- [ ] `README.md` documentation
- [ ] `QUICK_START.md` guide
- [ ] `API_INTEGRATION_GUIDE.md` documentation
- [ ] `ANDROID_SETUP.md` documentation
- [ ] `BUILD_AND_DEPLOYMENT.md` guide
- [ ] `ARCHITECTURE.md` explanation

### Lib Folder Structure
```
lib/
├── config/
│   ├── [ ] app_config.dart
│   ├── [ ] app_constants.dart
│   └── [ ] app_theme.dart
├── models/
│   ├── auth/
│   │   └── [ ] user_model.dart
│   ├── product/
│   │   ├── [ ] product_model.dart
│   │   └── [ ] category_model.dart
│   ├── cart/
│   │   └── [ ] cart_item_model.dart
│   └── order/
│       └── [ ] order_model.dart
├── services/
│   ├── [ ] api_service.dart
│   ├── [ ] auth_service.dart
│   ├── [ ] product_service.dart
│   ├── [ ] order_service.dart
│   └── [ ] local_storage_service.dart
├── providers/
│   ├── [ ] auth_provider.dart
│   ├── [ ] product_provider.dart
│   ├── [ ] cart_provider.dart
│   └── [ ] order_provider.dart
├── screens/
│   ├── splash/
│   │   └── [ ] splash_screen.dart
│   ├── auth/
│   │   ├── [ ] login_screen.dart
│   │   └── [ ] signup_screen.dart
│   └── customer/
│       ├── [ ] home_screen.dart
│       ├── [ ] cart_screen.dart
│       ├── [ ] checkout_screen.dart
│       ├── [ ] order_history_screen.dart
│       ├── [ ] order_tracking_screen.dart
│       └── [ ] profile_screen.dart
├── widgets/
│   ├── [ ] product_card.dart
│   ├── [ ] category_chip.dart
│   ├── [ ] cart_item_tile.dart
│   └── [ ] custom_bottom_nav.dart
├── [ ] main.dart
└── [ ] app.dart
```

### Assets Folder
- [ ] `assets/images/` folder created
- [ ] `assets/fonts/poppins/` folder created
- [ ] Poppins font files (.ttf) downloaded
- [ ] App logo/images ready (optional)

### Android Configuration
- [ ] `android/app/build.gradle` configured
- [ ] `android/app/src/main/AndroidManifest.xml` updated
- [ ] `android/gradle.properties` correct
- [ ] `android/app/src/debug/AndroidManifest.xml` has cleartext permission

---

## ⚙️ Dependencies & Configuration

### Pubspec.yaml Verification
- [ ] All packages listed in pubspec.yaml
- [ ] `dio: ^5.3.1` or higher
- [ ] `provider: ^6.0.0` or higher
- [ ] `shared_preferences: ^2.2.0` or higher
- [ ] `flutter_dotenv: ^5.1.0` or higher
- [ ] `intl: ^0.19.0` or higher
- [ ] Other optional packages present
- [ ] Dev dependencies for testing

### Dependencies Installation
- [ ] `flutter pub get` executed
- [ ] No dependency conflicts
- [ ] Build cache cleared
- [ ] `pubspec.lock` generated

### Environment Configuration
- [ ] `.env` file exists in root folder
- [ ] `API_BASE_URL` set correctly:
  - [ ] For your network IP (e.g., `http://192.168.1.5`)
  - [ ] Or for local testing (e.g., `http://10.0.2.2`)
- [ ] `API_TIMEOUT_SECONDS` set (30 seconds recommended)
- [ ] All required keys present from `.env.example`

---

## 🔌 Backend API Verification

### API Endpoints Reachable
- [ ] Test login endpoint: `POST /api/auth/login`
  - From Postman or cURL
  - Returns token and user data
- [ ] Test products endpoint: `GET /api/products/list`
  - Returns array of products
- [ ] Test categories endpoint: `GET /api/categories/list`
  - Returns array of categories
- [ ] Test orders endpoint: `POST /api/orders/create`
  - Can create new order
- [ ] Test order tracking: `GET /api/orders/track`
  - Returns order details

### Database Tables Verified
- [ ] `rpos_customers` exists with columns
- [ ] `rpos_products` exists with columns
- [ ] `rpos_categories` exists with columns
- [ ] `rpos_orders` exists with columns
- [ ] `rpos_order_items` exists with columns
- [ ] `rpos_payments` exists with columns
- [ ] At least one test customer account exists
- [ ] At least one test product exists
- [ ] At least one test category exists

### CORS Configuration
- [ ] Backend returns `Access-Control-Allow-Origin: *`
- [ ] Backend returns `Access-Control-Allow-Methods: GET, POST, OPTIONS`
- [ ] Authorization header is accepted
- [ ] Preflight requests (OPTIONS) are handled

---

## 🚀 First Run Checklist

### Preparation
- [ ] XAMPP running (MySQL + Apache)
- [ ] `.env` file configured with correct API URL
- [ ] All files saved
- [ ] No syntax errors in code

### Android Emulator Setup
- [ ] Android emulator created (API 24+)
- [ ] Emulator can be launched: `flutter devices`
- [ ] Emulator supports network access
- [ ] For emulator, API URL points to `10.0.2.2`

### Initial Run
- [ ] Execute: `flutter run`
- [ ] App launches without crash
- [ ] Splash screen appears (2 seconds)
- [ ] App doesn't show "API Connection Error"
- [ ] Login screen appears
- [ ] No red error boxes on screen

---

## ✅ Feature Testing Checklist

### Authentication Features
- [ ] **Login Screen**
  - [ ] Form validation works (empty fields show error)
  - [ ] Password show/hide toggle works
  - [ ] Login button enabled when email and password entered
  - [ ] Login with valid credentials works
  - [ ] Invalid credentials show error message
  - [ ] Loading spinner shows during login
  - [ ] User name appears after successful login

- [ ] **Sign Up Screen**
  - [ ] All form fields required validation
  - [ ] Email format validation works
  - [ ] Phone number validation (10+ digits)
  - [ ] Password confirmation matches
  - [ ] Terms checkbox required
  - [ ] Sign up successfully creates account
  - [ ] Redirects to login with success message

- [ ] **Logout**
  - [ ] Logout button visible in profile
  - [ ] Logout clears token and user
  - [ ] Returns to login screen

### Product & Shopping Features
- [ ] **Home Screen**
  - [ ] Products load on screen
  - [ ] All products display with images and prices
  - [ ] Category chips visible
  - [ ] Can filter by category
  - [ ] Search bar filters products
  - [ ] Pull-to-refresh works
  - [ ] Loading skeleton shows while fetching

- [ ] **Product Details**
  - [ ] Product card shows all info
  - [ ] Stock status displays correctly
  - [ ] Price formatted correctly
  - [ ] Out-of-stock items marked

- [ ] **Shopping Cart**
  - [ ] Add to cart increases item count
  - [ ] Cart count in bottom nav updates
  - [ ] Cart items display correctly
  - [ ] Quantity controls work (+ and -)
  - [ ] Remove item button works
  - [ ] Subtotal calculated correctly
  - [ ] Delivery fee shown
  - [ ] Total calculated correctly (subtotal + delivery)
  - [ ] Empty cart shows placeholder
  - [ ] Minimum order amount validation works

### Checkout & Orders
- [ ] **Checkout Screen**
  - [ ] Order summary shows correct items
  - [ ] Can enter delivery address
  - [ ] Address validation (min 10 chars)
  - [ ] Terms checkbox shown and required
  - [ ] Place Order button creates order
  - [ ] Loading state during order creation
  - [ ] Success dialog shows order number
  - [ ] Cart clears after order

- [ ] **Order History**
  - [ ] Orders list loads
  - [ ] Shows order code, total, status, date
  - [ ] Status badges color-coded
  - [ ] Can tap order to view details
  - [ ] Pull-to-refresh works
  - [ ] Empty state shows if no orders

- [ ] **Order Tracking**
  - [ ] Status timeline appears
  - [ ] Current status shows animated indicator
  - [ ] Completed statuses show checkmark
  - [ ] Order items listed with quantities
  - [ ] Delivery address shown
  - [ ] Refresh button works
  - [ ] Auto-updates every 5-10 seconds

### User Profile
- [ ] **Profile Screen**
  - [ ] User name displays
  - [ ] Email shows
  - [ ] Phone shows
  - [ ] Member since date shows
  - [ ] Profile menu items visible
  - [ ] Edit Profile option present
  - [ ] Change Password option present
  - [ ] Help & Support option
  - [ ] About Us option
  - [ ] Logout option works

### Navigation
- [ ] **Bottom Navigation**
  - [ ] Home tab works
  - [ ] Orders tab works
  - [ ] Cart tab shows badge with count
  - [ ] Profile tab works
  - [ ] Active tab highlighted
  - [ ] Tab switching smooth and no data loss

### UI/UX
- [ ] **Design**
  - [ ] Colors follow Material Design 3
  - [ ] Fonts are Poppins
  - [ ] Spacing consistent
  - [ ] No overlap or misaligned text
  - [ ] All buttons responsive

- [ ] **Responsiveness**
  - [ ] Works on screen sizes 4.5" - 7"
  - [ ] Forms don't have keyboard overlap
  - [ ] Images scale correctly
  - [ ] Text readable on all sizes

- [ ] **Performance**
  - [ ] App opens in < 3 seconds
  - [ ] Product list loads in < 2 seconds
  - [ ] No frozen screens during API calls
  - [ ] Smooth 60 FPS animations
  - [ ] Hot reload works

### Error Handling
- [ ] **Network Errors**
  - [ ] Connection error shows message
  - [ ] Retry button available
  - [ ] Timeout handled gracefully
  - [ ] No crash on network failure

- [ ] **Validation Errors**
  - [ ] Form validation shows inline errors
  - [ ] Invalid email rejected
  - [ ] Invalid phone rejected
  - [ ] Empty fields caught

---

## 🔒 Security Checklist

- [ ] Sensitive data not logged
- [ ] Token stored securely
- [ ] API calls use HTTPS (when ready)
- [ ] No hardcoded passwords
- [ ] No API URLs hardcoded (use .env)
- [ ] User data not exposed in logs
- [ ] Secure storage ready (flutter_secure_storage)

---

## 📦 Android APK Build Checklist

### Debug APK
- [ ] Clean build: `flutter clean`
- [ ] Get dependencies: `flutter pub get`
- [ ] Build debug APK: `flutter build apk --debug`
- [ ] APK created in: `build/app/outputs/apk/debug/app-debug.apk`
- [ ] APK installs on device
- [ ] App launches without crashes

### Release APK (Before Deployment)
- [ ] Signing key generated: `key.jks`
- [ ] `key.properties` file created with passwords
- [ ] Version code incremented
- [ ] Version name updated
- [ ] Build release APK: `flutter build apk --release`
- [ ] APK size < 100MB (if possible)
- [ ] Signing successful (no errors)
- [ ] APK location: `build/app/outputs/apk/release/app-release.apk`

### Play Store Release
- [ ] Build app bundle: `flutter build appbundle --release`
- [ ] Bundle created: `build/app/outputs/bundle/release/app-release.aab`
- [ ] Bundle size < 100MB
- [ ] Bundle signed correctly
- [ ] Ready for Play Console submission

---

## 📊 Performance Benchmarks

### Target Metrics
- [ ] Splash screen duration: 2-3 seconds
- [ ] Login screen load: < 1 second
- [ ] Products list load: < 2 seconds
- [ ] Add to cart delay: < 500ms
- [ ] Order creation: < 3 seconds
- [ ] Order tracking refresh: < 1 second

### Optimization Checks
- [ ] Images compressed and cached
- [ ] API responses minimal payload
- [ ] Unnecessary rebuilds avoided
- [ ] ListView uses lazy loading
- [ ] Heavy operations in separate thread

---

## 🐛 Known Issues & Workarounds

| Issue | Workaround |
|-------|-----------|
| API calls fail on emulator | Use `10.0.2.2` instead of `localhost` |
| Cleartext traffic blocked | Add permission to AndroidManifest.xml |
| Build fails | Run `flutter clean && flutter pub get` |
| Hot reload fails | Restart app with `R` or `flutter run` |
| Images don't load | Check full image URLs are correct |
| Cart persists incorrectly | Clear app data or restart |

---

## 🚀 Before Release Deployment

### Final Audit
- [ ] All features tested thoroughly
- [ ] No console errors or warnings
- [ ] Code formatted and clean
- [ ] Comments added where needed
- [ ] No hardcoded test data
- [ ] Logging disabled in production
- [ ] Privacy policy created
- [ ] App screenshots captured
- [ ] App title and description ready
- [ ] App icon in place
- [ ] Terms of service ready

### Submission
- [ ] Release APK/AAB built successfully
- [ ] Signed with production key
- [ ] Version code incremented
- [ ] Ready for Google Play Store

---

## 📞 Troubleshooting Checklist

If something doesn't work, check:

### App Won't Start
- [ ] Check `.env` file exists and API_BASE_URL is correct
- [ ] Check XAMPP is running
- [ ] Check Android emulator or device is connected
- [ ] Check `flutter doctor` output (all green?)
- [ ] Try: `flutter clean && flutter pub get && flutter run`

### API Errors
- [ ] Check API endpoint is correct in `.env`
- [ ] Test endpoint with Postman first
- [ ] Check CORS headers in PHP backend
- [ ] Check database connection working
- [ ] Run: `flutter pub get` again
- [ ] Check API response format matches models

### Login Fails
- [ ] Verify user exists in database
- [ ] Password is correct (case sensitive)
- [ ] Email format is correct
- [ ] Backend MySQL is running
- [ ] Check PHP error logs
- [ ] Test login with Postman first

### Products Don't Load
- [ ] Check database has products
- [ ] Check API endpoint works (Postman)
- [ ] Check database connection
- [ ] Verify category IDs match
- [ ] Check image URLs are complete

### Cart Issues
- [ ] Clear app data and try again
- [ ] Check SharedPreferences not corrupted
- [ ] Verify CartProvider initialization
- [ ] Check minimum order amount in constants

---

## ✨ Congratulations!

If you've checked all items above, your Flutter app is ready for:
- ✅ Thorough testing
- ✅ User acceptance testing (UAT)
- ✅ Beta distribution
- ✅ Production release

---

**Happy Testing! 🎉**

For any issues, refer to the specific documentation files or check the code comments for more details.
