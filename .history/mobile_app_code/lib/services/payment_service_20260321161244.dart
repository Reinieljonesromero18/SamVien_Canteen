/// lib/services/payment_service.dart - Payment Operations
library;

import 'package:dio/dio.dart';
import 'package:url_launcher/url_launcher.dart';
import '../config/app_config.dart';
import '../config/paypal_config.dart';
import '../models/payment/payment_model.dart';
import '../models/payment/receipt_model.dart';
import 'api_service.dart';

class PaymentService {
  final ApiService _apiService = ApiService();

  /// Process Cash Payment
  Future<PaymentResponse> processCashPayment({
    required String orderCode,
    required String customerId,
    required double amount,
    required String discountType,
    required double discountPercentage,
    required double discountAmount,
    required double customerPayment,
  }) async {
    try {
      // Generate payment ID
      final paymentId = 'PAY-${DateTime.now().millisecondsSinceEpoch}';

      final response = await _apiService.post(
        AppConfig.processPaymentEndpoint,
        data: {
          'pay_id': paymentId,
          'order_code': orderCode,
          'customer_id': customerId,
          'pay_amt': amount,
          'pay_method': 'Cash',
          'discount_type': discountType,
          'discount_percentage': discountPercentage,
          'discount_amount': discountAmount,
          'customer_payment': customerPayment,
          'change_amount': (customerPayment - amount) > 0 ? (customerPayment - amount) : 0,
        },
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final data = response.data as Map<String, dynamic>;

        if (data['success'] == true) {
          final paymentData = data['payment'] as Map<String, dynamic>?;
          final payment = paymentData != null ? PaymentModel.fromJson(paymentData) : null;

          return PaymentResponse(
            success: true,
            message: data['message']?.toString() ?? 'Payment processed successfully',
            payment: payment,
          );
        }
      }

      return PaymentResponse(
        success: false,
        message: response.data['message']?.toString() ?? 'Failed to process payment',
      );
    } on DioException catch (e) {
      return PaymentResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Process Cash on Delivery
  Future<PaymentResponse> processCashOnDelivery({
    required String orderCode,
    required String customerId,
    required double amount,
  }) async {
    try {
      // Generate payment ID
      final paymentId = 'COD-${DateTime.now().millisecondsSinceEpoch}';

      final response = await _apiService.post(
        AppConfig.processPaymentEndpoint,
        data: {
          'pay_id': paymentId,
          'order_code': orderCode,
          'customer_id': customerId,
          'pay_amt': amount,
          'pay_method': 'Cash on Delivery',
          'discount_type': 'None',
          'discount_percentage': 0,
          'discount_amount': 0,
          'customer_payment': 0,
          'change_amount': 0,
        },
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final data = response.data as Map<String, dynamic>;

        if (data['success'] == true) {
          return PaymentResponse(
            success: true,
            message: data['message']?.toString() ?? 'Cash on Delivery scheduled successfully',
          );
        }
      }

      return PaymentResponse(
        success: false,
        message: response.data['message']?.toString() ?? 'Failed to schedule Cash on Delivery',
      );
    } on DioException catch (e) {
      return PaymentResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Initiate PayPal Payment - Calls backend to generate PayPal token
  Future<PaymentResponse> initiatePayPalPayment({
    required String orderCode,
    required String customerId,
    required double amount,
    required String discountType,
    required double discountPercentage,
    required double discountAmount,
    required String customerName,
  }) async {
    try {
      print('💳 [PAYPAL] Initiating PayPal payment for order #$orderCode');
      
      // Generate payment ID
      final paymentId = 'PAYPAL-${DateTime.now().millisecondsSinceEpoch}';

      final response = await _apiService.post(
        AppConfig.paypalInitiateEndpoint,
        data: {
          'pay_id': paymentId,
          'order_code': orderCode,
          'customer_id': customerId,
          'pay_amt': amount,
          'discount_type': discountType,
          'discount_percentage': discountPercentage,
          'discount_amount': discountAmount,
        },
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final data = response.data as Map<String, dynamic>;

        if (data['success'] == true) {
          // Get PayPal token from backend response
          final paypalToken = data['paypal_token']?.toString();
          
          print('💳 [PAYPAL] Token generated: $paypalToken');
          
          return PaymentResponse(
            success: true,
            message: paypalToken ?? '', // Return token as message for use in next step
            payment: data['payment'] != null 
                ? PaymentModel.fromJson(data['payment'] as Map<String, dynamic>)
                : null,
          );
        }
      }

      return PaymentResponse(
        success: false,
        message: response.data['message']?.toString() ?? 'Failed to initiate PayPal payment',
      );
    } on DioException catch (e) {
      print('❌ [PAYPAL] Error: ${ApiService.handleError(e)}');
      return PaymentResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Open PayPal checkout - Launches PayPal app or website
  Future<bool> openPayPalCheckout(String paypalToken) async {
    try {
      print('🌐 [PAYPAL] Opening PayPal checkout with token: $paypalToken');
      
      // Try to open PayPal app first
      final paypalAppUrl = 'com.paypal.android://xo/paypalcheckout/?token=$paypalToken';
      
      if (await canLaunchUrl(Uri.parse(paypalAppUrl))) {
        print('📱 [PAYPAL] Opening PayPal app');
        return await launchUrl(
          Uri.parse(paypalAppUrl),
          mode: LaunchMode.externalApplication,
        );
      }
      
      // Fallback to web checkout
      final webCheckoutUrl = '${PayPalConfig.baseUrl}/checkoutnow?token=$paypalToken';
      print('🌐 [PAYPAL] Opening web checkout: $webCheckoutUrl');
      
      return await launchUrl(
        Uri.parse(webCheckoutUrl),
        mode: LaunchMode.externalApplication,
      );
    } catch (e) {
      print('❌ [PAYPAL] Failed to launch PayPal: $e');
      return false;
    }
  }

  /// Verify PayPal Payment Status
  Future<PaymentResponse> verifyPayPalPayment(String orderCode) async {
    try {
      print('✅ [PAYPAL] Verifying payment for order #$orderCode');
      
      final response = await _apiService.post(
        '${AppConfig.verifyPaymentEndpoint}?order_code=$orderCode',
        data: {'pay_method': 'PayPal'},
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;

        if (data['success'] == true && data['payment'] != null) {
          final paymentData = data['payment'] as Map<String, dynamic>;
          print('✅ [PAYPAL] Payment verified successfully for order #$orderCode');
          
          return PaymentResponse(
            success: true,
            message: 'Payment verified',
            payment: PaymentModel.fromJson(paymentData),
          );
        }
      }

      print('⚠️ [PAYPAL] Payment verification pending/failed for order #$orderCode');
      return PaymentResponse(
        success: false,
        message: 'Payment verification pending. Please check your PayPal account.',
      );
    } on DioException catch (e) {
      return PaymentResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Verify Payment Status (Generic)
  Future<PaymentResponse> verifyPaymentStatus(String orderCode) async {
    try {
      final response = await _apiService.get(
        '${AppConfig.verifyPaymentEndpoint}?order_code=$orderCode',
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;

        if (data['success'] == true && data['payment'] != null) {
          final paymentData = data['payment'] as Map<String, dynamic>;
          return PaymentResponse(
            success: true,
            message: 'Payment verified',
            payment: PaymentModel.fromJson(paymentData),
          );
        }
      }

      return PaymentResponse(
        success: false,
        message: 'Failed to verify payment',
      );
    } on DioException catch (e) {
      return PaymentResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Get Receipt for Order
  Future<ReceiptResponse> getReceipt(String orderCode) async {
    try {
      final response = await _apiService.get(
        '${AppConfig.getReceiptEndpoint}?order_code=$orderCode',
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;

        if (data['success'] == true && data['receipt'] != null) {
          final receipt = ReceiptModel.fromJson(data['receipt'] as Map<String, dynamic>);
          return ReceiptResponse(
            success: true,
            message: 'Receipt retrieved successfully',
            receipt: receipt,
          );
        }
      }

      return ReceiptResponse(
        success: false,
        message: response.data['message']?.toString() ?? 'Failed to get receipt',
      );
    } on DioException catch (e) {
      return ReceiptResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Handle PayPal Return - Called when user returns from PayPal
  /// This method verifies with backend that payment was completed
  Future<PaymentResponse> handlePayPalReturn({
    required String orderCode,
    required String customerId,
    String? paymentId,
    String? paypalToken,
  }) async {
    try {
      print('✅ [PAYPAL] PayPal returned. Verifying payment for order #$orderCode');
      
      if (paypalToken == null || paypalToken.isEmpty) {
        print('❌ [PAYPAL] Missing PayPal token for verification');
        return PaymentResponse(
          success: false,
          message: 'PayPal token missing. Payment verification failed.',
        );
      }

      // Call NEW backend PayPal verify endpoint to capture the order
      // This mirrors the website's paypal_success.php
      final response = await _apiService.post(
        AppConfig.paypalVerifyEndpoint, // /api/payments/paypal/verify.php
        data: {
          'paypal_token': paypalToken, // The order ID from PayPal
          'pay_id': paymentId,         // Our internal payment ID
          'order_code': orderCode,
          'customer_id': customerId,
        },
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;

        if (data['success'] == true) {
          print('✅ [PAYPAL] Payment verified and captured successfully for order #$orderCode');
          
          final paymentData = data['payment'] as Map<String, dynamic>?;
          final payment = paymentData != null ? PaymentModel.fromJson(paymentData) : null;
          
          return PaymentResponse(
            success: true,
            message: 'Payment verified and completed',
            payment: payment,
          );
        } else {
          print('⚠️ [PAYPAL] Payment verification failed: ${data['message']}');
          return PaymentResponse(
            success: false,
            message: data['message']?.toString() ?? 'Payment verification failed',
          );
        }
      }

      print('⚠️ [PAYPAL] Unexpected response code: ${response.statusCode}');
      return PaymentResponse(
        success: false,
        message: 'Payment verification failed. Status code: ${response.statusCode}',
      );
    } on DioException catch (e) {
      print('❌ [PAYPAL] Verification DioException: ${ApiService.handleError(e)}');
      return PaymentResponse(
        success: false,
        message: 'Payment verification error: ${ApiService.handleError(e)}',
      );
    } catch (e) {
      print('❌ [PAYPAL] Verification exception: $e');
      return PaymentResponse(
        success: false,
        message: 'Payment verification error: ${e.toString()}',
      );
    }
  }

  /// Poll payment status - Used to check payment status periodically
  /// Useful when verification returns pending
  Future<PaymentResponse> pollPaymentStatus(String orderCode) async {
    try {
      print('🔄 [PAYMENT] Polling status for order #$orderCode');
      // For now, just call verify payment
      final response = await _apiService.post(
        '${AppConfig.verifyPaymentEndpoint}?order_code=$orderCode',
        data: {'pay_method': 'PayPal'},
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;

        if (data['success'] == true && data['payment'] != null) {
          final paymentData = data['payment'] as Map<String, dynamic>;
          print('✅ [PAYMENT] Status poll successful for order #$orderCode');
          
          return PaymentResponse(
            success: true,
            message: 'Payment verified',
            payment: PaymentModel.fromJson(paymentData),
          );
        }
      }

      print('⚠️ [PAYMENT] Status poll: payment still pending');
      return PaymentResponse(
        success: false,
        message: 'Payment status pending. Please try again.',
      );
    } catch (e) {
      return PaymentResponse(
        success: false,
        message: 'Error polling payment status: ${e.toString()}',
      );
    }
  }
}
