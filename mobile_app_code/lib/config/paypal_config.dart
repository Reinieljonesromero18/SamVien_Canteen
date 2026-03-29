/// lib/config/paypal_config.dart - PayPal Configuration
library;

class PayPalConfig {
  // PayPal API Configuration
  // Using sandbox for testing, change to production when ready
  static const String mode = 'sandbox'; // 'sandbox' or 'production'
  
  // PayPal Credentials (CHANGE THESE TO YOUR PAYPAL CREDENTIALS)
  static const String clientId = 'YOUR_SANDBOX_CLIENT_ID'; // Get from https://developer.paypal.com
  static const String clientSecret = 'YOUR_SANDBOX_CLIENT_SECRET'; // Get from https://developer.paypal.com
  
  // PayPal Endpoints
  static const String sandboxBaseUrl = 'https://www.sandbox.paypal.com';
  static const String productionBaseUrl = 'https://www.paypal.com';
  
  static String get baseUrl => mode == 'sandbox' ? sandboxBaseUrl : productionBaseUrl;
  
  // Checkout return URLs - Using deep links to return to app
  // Import AppConfig to use these in actual API calls
  static String getReturnUrl() => 'samviencanteen://payment/paypal/return';
  static String getCancelUrl() => 'samviencanteen://payment/paypal/cancel';
  
  // PayPal checkout URL for web
  static String getCheckoutUrl(String token) => '$baseUrl/checkoutnow?token=$token';
  
  // PayPal app deep link for mobile
  static String getAppDeepLink(String token) => 'com.paypal.android://xo/paypalcheckout/?token=$token';
  
  // Currency (PHP for Philippines)
  static const String currency = 'PHP';
  
  // Payment description template
  static String getPaymentDescription(String orderCode, String customerName) => 
      'Order #$orderCode - Food Delivery Payment for $customerName';
}
