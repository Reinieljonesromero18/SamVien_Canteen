/// lib/config/app_config.dart - Application Configuration
library;

class AppConfig {
  // API Configuration
  static const String apiBaseUrl = 'http://192.168.68.107/SamVien_Canteen';

  static const int apiTimeoutSeconds = 60; // 60 seconds for API operations
  static const int apiConnectTimeoutSeconds = 30; // 30 seconds for connection
  
  // Deep Linking Configuration
  static const String deepLinkScheme = 'samviencanteen';
  static const String deepLinkHost = 'payment';
  static const String paypalReturnPath = 'paypal/return';
  static const String paypalCancelPath = 'paypal/cancel';
  
  // Full deep link URLs for PayPal
  static String get paypalReturnUrl => '$deepLinkScheme://$deepLinkHost/$paypalReturnPath';
  static String get paypalCancelUrl => '$deepLinkScheme://$deepLinkHost/$paypalCancelPath';
  
  // App Configuration
  static const String appName = 'SamVien Canteen';
  static const String appVersion = '1.0.0';
  
  // Feature Configuration
  static const double deliveryFee = 50.0;
  static const double minOrderAmount = 100.0;
  
  // API Endpoints - Auth
  static const String loginEndpoint = '/api/auth/login';
  static const String registerEndpoint = '/api/auth/register';
  static const String updateProfileEndpoint = '/api/auth/update-profile';
  static const String getProfileEndpoint = '/api/auth/profile';
  static const String changePasswordEndpoint = '/api/auth/change-password';
  
  // API Endpoints - Products & Categories
  static const String productsEndpoint = '/api/products/list';
  static const String categoriesEndpoint = '/api/categories/list';
  
  // API Endpoints - Orders & Tracking
  static const String ordersEndpoint = '/api/orders/list';
  static const String createOrderEndpoint = '/api/orders/create';
  static const String trackOrderEndpoint = '/api/orders/track';
  static const String ridersEndpoint = '/api/orders/riders';
  
  // Payment Endpoints
  static const String processPaymentEndpoint = '/api/payments/process';
  static const String paypalInitiateEndpoint = '/api/payments/paypal/initiate';
  static const String paypalVerifyEndpoint = '/api/payments/paypal/verify';
  static const String verifyPaymentEndpoint = '/api/payments/verify';
  static const String getReceiptEndpoint = '/api/payments/get-receipt';
  
  // Storage Keys
  static const String tokenKey = 'auth_token';
  static const String userKey = 'user_data';
  static const String cartKey = 'cart_items';
}
