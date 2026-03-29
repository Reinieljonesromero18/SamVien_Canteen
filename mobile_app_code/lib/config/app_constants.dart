/// lib/config/app_constants.dart - Constants, Colors, Strings
library;

import 'package:flutter/material.dart';

// Colors
class AppColors {
  static const Color primary = Color(0xFF2dce89);      // Website Green (main brand)
  static const Color primaryDark = Color(0xFF24a46d);  // Website Green Dark
  static const Color secondary = Color(0xFF2dce89);    // Green
  static const Color accent = Color(0xFF2dce89);       // Green accent
  static const Color warning = Color(0xFFF59E0B);      // Amber
  static const Color danger = Color(0xFFEF4444);       // Red
  
  static const Color background = Color(0xFFFAFAFA);   // Light gray
  static const Color surface = Color(0xFFFFFFFF);      // White
  static const Color border = Color(0xFFE5E7EB);       // Border gray
  static const Color borderColor = Color(0xFFE5E7EB);  // Border gray (alias)
  static const Color inputBorder = Color(0xFFD1D5DB);  // Input border gray
  
  static const Color textPrimary = Color(0xFF111827);  // Dark
  static const Color textSecondary = Color(0xFF6B7280);// Gray
  static const Color textHint = Color(0xFF9CA3AF);     // Light gray
  
  static const Color success = Color(0xFF2dce89);      // Green (website color)
  static const Color error = Color(0xFFEF4444);        // Red
}

// Padding & Spacing
class AppSpacing {
  static const double xs = 4.0;
  static const double sm = 8.0;
  static const double md = 16.0;
  static const double lg = 24.0;
  static const double xl = 32.0;
  static const double xxl = 48.0;
}

// Border Radius
class AppRadius {
  static const double sm = 8.0;
  static const double md = 12.0;
  static const double lg = 16.0;
  static const double full = 999.0;
}

// Typography
class AppFontSizes {
  static const double xs = 10.0;
  static const double sm = 12.0;
  static const double base = 14.0;
  static const double lg = 16.0;
  static const double xl = 18.0;
  static const double xxl = 20.0;
  static const double xxxl = 24.0;
}

// Durations
class AppDurations {
  static const Duration splashDuration = Duration(seconds: 2);
  static const Duration shortAnimation = Duration(milliseconds: 300);
  static const Duration normalAnimation = Duration(milliseconds: 500);
  static const Duration longAnimation = Duration(milliseconds: 800);
}

// API Error Messages
class AppStrings {
  static const String appName = 'SamVien';
  
  // Errors
  static const String networkError = 'Network error. Please check your connection.';
  static const String serverError = 'Server error. Please try again.';
  static const String invalidCredentials = 'Invalid email or password.';
  static const String emailInUse = 'Email already registered.';
  static const String invalidEmail = 'Invalid email address.';
  static const String passwordTooShort = 'Password must be at least 6 characters.';
  static const String passwordMismatch = 'Passwords do not match.';
  static const String unknownError = 'Something went wrong. Please try again.';
  
  // Success Messages
  static const String loginSuccess = 'Login successful!';
  static const String registerSuccess = 'Registration successful!';
  static const String logoutSuccess = 'Logged out successfully.';
  static const String addedToCart = 'Added to cart!';
  static const String orderPlaced = 'Order placed successfully!';
  
  // Labels
  static const String email = 'Email';
  static const String password = 'Password';
  static const String confirmPassword = 'Confirm Password';
  static const String fullName = 'Full Name';
  static const String phoneNumber = 'Phone Number';
  static const String login = 'Login';
  static const String signup = 'Sign Up';
  static const String forgotPassword = 'Forgot Password?';
  static const String dontHaveAccount = 'Don\'t have an account?';
  static const String alreadyHaveAccount = 'Already have an account?';
  static const String continueAsGuest = 'Continue as Guest';
  static const String home = 'Home';
  static const String search = 'Search';
  static const String cart = 'Cart';
  static const String orders = 'Orders';
  static const String profile = 'Profile';
  static const String categories = 'Categories';
  static const String allProducts = 'All Products';
  static const String addToCart = 'Add to Cart';
  static const String removeFromCart = 'Remove from Cart';
  static const String quantity = 'Quantity';
  static const String subtotal = 'Subtotal';
  static const String deliveryFee = 'Delivery Fee';
  static const String total = 'Total';
  static const String checkout = 'Checkout';
  static const String placeOrder = 'Place Order';
  static const String orderHistory = 'Order History';
  static const String trackOrder = 'Track Order';
  static const String orderStatus = 'Order Status';
  static const String noOrders = 'No orders yet';
  static const String noProducts = 'No products available';
  static const String deliveryAddress = 'Delivery Address';
  static const String selectDeliveryAddress = 'Select Delivery Address';
  static const String newAddress = 'New Address';
  static const String logout = 'Logout';
  static const String settings = 'Settings';
  static const String aboutUs = 'About Us';
  static const String termsAndConditions = 'Terms & Conditions';
  static const String privacyPolicy = 'Privacy Policy';
}

// Order Status
class OrderStatusConstants {
  static const String pending = 'Pending';
  static const String confirmed = 'Confirmed';
  static const String preparing = 'Preparing';
  static const String ready = 'Ready';
  static const String outForDelivery = 'Out for Delivery';
  static const String delivered = 'Delivered';
  static const String cancelled = 'Cancelled';
}
