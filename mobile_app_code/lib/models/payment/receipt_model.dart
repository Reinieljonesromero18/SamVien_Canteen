/// lib/models/payment/receipt_model.dart
library;

import '../order/order_model.dart';

class ReceiptModel {
  final String id;
  final String receiptNumber;
  final String orderCode;
  final String customerId;
  final String customerName;
  final String customerEmail;
  final String customerPhone;
  final List<OrderItemModel> items;
  final double subtotal;
  final double deliveryFee;
  final double discountAmount;
  final double taxAmount;
  final double totalAmount;
  final String paymentMethod;
  final String? transactionId;
  final double? amountTendered;
  final double? changeAmount;
  final String status;
  final DateTime issuedAt;
  final String storeName;
  final String storeAddress;
  final String storePhone;

  ReceiptModel({
    required this.id,
    required this.receiptNumber,
    required this.orderCode,
    required this.customerId,
    required this.customerName,
    required this.customerEmail,
    required this.customerPhone,
    required this.items,
    required this.subtotal,
    required this.deliveryFee,
    required this.discountAmount,
    required this.taxAmount,
    required this.totalAmount,
    required this.paymentMethod,
    this.transactionId,
    this.amountTendered,
    this.changeAmount,
    required this.status,
    required this.issuedAt,
    this.storeName = 'SamVien ',
    this.storeAddress = '68, Brgy Siena, Don Jose Santo Domingo Avenue Quezon City',
    this.storePhone = '(+63) 9686589405',
  });

  /// Convert JSON to ReceiptModel
  factory ReceiptModel.fromJson(Map<String, dynamic> json) {
    return ReceiptModel(
      id: json['id']?.toString() ?? '',
      receiptNumber: json['receipt_number']?.toString() ?? '',
      orderCode: json['order_code']?.toString() ?? '',
      customerId: json['customer_id']?.toString() ?? '',
      customerName: json['customer_name']?.toString() ?? '',
      customerEmail: json['customer_email']?.toString() ?? '',
      customerPhone: json['customer_phone']?.toString() ?? '',
      items: (json['items'] as List?)
              ?.map((item) => OrderItemModel.fromJson(item as Map<String, dynamic>))
              .toList() ??
          [],
      subtotal: double.tryParse(json['subtotal']?.toString() ?? '0') ?? 0.0,
      deliveryFee: double.tryParse(json['delivery_fee']?.toString() ?? '0') ?? 0.0,
      discountAmount: double.tryParse(json['discount_amount']?.toString() ?? '0') ?? 0.0,
      taxAmount: double.tryParse(json['tax_amount']?.toString() ?? '0') ?? 0.0,
      totalAmount: double.tryParse(json['total_amount']?.toString() ?? '0') ?? 0.0,
      paymentMethod: json['payment_method']?.toString() ?? 'Unknown',
      transactionId: json['transaction_id']?.toString(),
      amountTendered: double.tryParse(json['amount_tendered']?.toString() ?? '0'),
      changeAmount: double.tryParse(json['change_amount']?.toString() ?? '0'),
      status: json['status']?.toString() ?? 'Completed',
      issuedAt: json['issued_at'] != null
          ? DateTime.parse(json['issued_at'].toString())
          : DateTime.now(),
      storeName: json['store_name']?.toString() ?? 'SamVien Canteen',
      storeAddress: json['store_address']?.toString() ?? '123 Main Street, City',
      storePhone: json['store_phone']?.toString() ?? '+63-123-456-7890',
    );
  }

  /// Convert ReceiptModel to JSON
  Map<String, dynamic> toJson() => {
    'id': id,
    'receipt_number': receiptNumber,
    'order_code': orderCode,
    'customer_id': customerId,
    'customer_name': customerName,
    'customer_email': customerEmail,
    'customer_phone': customerPhone,
    'items': items.map((item) => item.toJson()).toList(),
    'subtotal': subtotal,
    'delivery_fee': deliveryFee,
    'discount_amount': discountAmount,
    'tax_amount': taxAmount,
    'total_amount': totalAmount,
    'payment_method': paymentMethod,
    'transaction_id': transactionId,
    'amount_tendered': amountTendered,
    'change_amount': changeAmount,
    'status': status,
    'issued_at': issuedAt.toIso8601String(),
    'store_name': storeName,
    'store_address': storeAddress,
    'store_phone': storePhone,
  };

  /// Copy with new values
  ReceiptModel copyWith({
    String? id,
    String? receiptNumber,
    String? orderCode,
    String? customerId,
    String? customerName,
    String? customerEmail,
    String? customerPhone,
    List<OrderItemModel>? items,
    double? subtotal,
    double? deliveryFee,
    double? discountAmount,
    double? taxAmount,
    double? totalAmount,
    String? paymentMethod,
    String? transactionId,
    double? amountTendered,
    double? changeAmount,
    String? status,
    DateTime? issuedAt,
    String? storeName,
    String? storeAddress,
    String? storePhone,
  }) {
    return ReceiptModel(
      id: id ?? this.id,
      receiptNumber: receiptNumber ?? this.receiptNumber,
      orderCode: orderCode ?? this.orderCode,
      customerId: customerId ?? this.customerId,
      customerName: customerName ?? this.customerName,
      customerEmail: customerEmail ?? this.customerEmail,
      customerPhone: customerPhone ?? this.customerPhone,
      items: items ?? this.items,
      subtotal: subtotal ?? this.subtotal,
      deliveryFee: deliveryFee ?? this.deliveryFee,
      discountAmount: discountAmount ?? this.discountAmount,
      taxAmount: taxAmount ?? this.taxAmount,
      totalAmount: totalAmount ?? this.totalAmount,
      paymentMethod: paymentMethod ?? this.paymentMethod,
      transactionId: transactionId ?? this.transactionId,
      amountTendered: amountTendered ?? this.amountTendered,
      changeAmount: changeAmount ?? this.changeAmount,
      status: status ?? this.status,
      issuedAt: issuedAt ?? this.issuedAt,
      storeName: storeName ?? this.storeName,
      storeAddress: storeAddress ?? this.storeAddress,
      storePhone: storePhone ?? this.storePhone,
    );
  }

  @override
  String toString() => 'ReceiptModel(receiptNumber: $receiptNumber, orderCode: $orderCode)';
}
