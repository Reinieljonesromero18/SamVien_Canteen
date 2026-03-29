/// lib/models/payment/payment_model.dart
library;

import 'receipt_model.dart';

// Payment model for transaction records
class PaymentModel {
  final String id;
  final String code;
  final String paymentId;
  final String orderCode;
  final String customerId;
  final double amount;
  final String paymentMethod;
  final String? discountType;
  final double? discountPercentage;
  final double? discountAmount;
  final double? customerPayment;
  final double? changeAmount;
  final String status;
  final DateTime createdAt;

  PaymentModel({
    required this.id,
    required this.code,
    required this.paymentId,
    required this.orderCode,
    required this.customerId,
    required this.amount,
    required this.paymentMethod,
    this.discountType,
    this.discountPercentage,
    this.discountAmount,
    this.customerPayment,
    this.changeAmount,
    required this.status,
    required this.createdAt,
  });

  factory PaymentModel.fromJson(Map<String, dynamic> json) {
    return PaymentModel(
      id: json['id']?.toString() ?? '',
      code: json['pay_code']?.toString() ?? '',
      paymentId: json['pay_id']?.toString() ?? '',
      orderCode: json['order_code']?.toString() ?? '',
      customerId: json['customer_id']?.toString() ?? '',
      amount: double.tryParse(json['pay_amt']?.toString() ?? '0') ?? 0.0,
      paymentMethod: json['pay_method']?.toString() ?? 'Unknown',
      discountType: json['discount_type']?.toString(),
      discountPercentage: double.tryParse(json['discount_percentage']?.toString() ?? '0'),
      discountAmount: double.tryParse(json['discount_amount']?.toString() ?? '0'),
      customerPayment: double.tryParse(json['customer_payment']?.toString() ?? '0'),
      changeAmount: double.tryParse(json['change_amount']?.toString() ?? '0'),
      status: json['status']?.toString() ?? 'Paid',
      createdAt: json['created_at'] != null
          ? DateTime.parse(json['created_at'].toString())
          : DateTime.now(),
    );
  }
}

class PaymentResponse {
  final bool success;
  final String message;
  final PaymentModel? payment;

  PaymentResponse({
    required this.success,
    required this.message,
    this.payment,
  });
}

class ReceiptResponse {
  final bool success;
  final String message;
  final ReceiptModel? receipt;

  ReceiptResponse({
    required this.success,
    required this.message,
    this.receipt,
  });
}

class DiscountOption {
  final String label;
  final String type;
  final double percentage;

  DiscountOption({
    required this.label,
    required this.type,
    required this.percentage,
  });

  static List<DiscountOption> get options => [
    DiscountOption(label: 'No Discount', type: 'None', percentage: 0),
    DiscountOption(label: 'Senior Citizen (20%)', type: 'Senior Citizen', percentage: 20),
    DiscountOption(label: 'PWD (20%)', type: 'PWD', percentage: 20),
  ];
}
