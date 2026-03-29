/// lib/models/order/order_model.dart
library;

class OrderModel {
  final String id;
  final String code;
  final String customerId;
  final String customerName;
  final List<OrderItemModel> items;
  final double subtotal;
  final double deliveryFee;
  final double total;
  final String status;
  final String? deliveryAddress;
  final String? riderName;
  final String? riderPhone;
  final DateTime createdAt;
  final DateTime? updatedAt;

  OrderModel({
    required this.id,
    required this.code,
    required this.customerId,
    required this.customerName,
    required this.items,
    required this.subtotal,
    required this.deliveryFee,
    required this.total,
    required this.status,
    this.deliveryAddress,
    this.riderName,
    this.riderPhone,
    required this.createdAt,
    this.updatedAt,
  });

  factory OrderModel.fromJson(Map<String, dynamic> json) {
    return OrderModel(
      id: json['order_id']?.toString() ?? '',
      code: json['order_code']?.toString() ?? '',
      customerId: json['customer_id']?.toString() ?? '',
      customerName: json['customer_name']?.toString() ?? '',
      items: (json['items'] as List?)
              ?.map((item) => OrderItemModel.fromJson(item as Map<String, dynamic>))
              .toList() ??
          [],
      subtotal: double.tryParse(json['subtotal']?.toString() ?? '0') ?? 0.0,
      deliveryFee: double.tryParse(json['delivery_fee']?.toString() ?? '0') ?? 0.0,
      total: double.tryParse(json['total']?.toString() ?? '0') ?? 0.0,
      status: json['order_status']?.toString() ?? 'Pending',
      deliveryAddress: json['delivery_address']?.toString(),
      riderName: json['rider_name']?.toString() ?? json['riderName']?.toString(),
      riderPhone: json['rider_phone']?.toString() ?? json['riderPhone']?.toString(),
      createdAt: json['created_at'] != null
          ? DateTime.parse(json['created_at'].toString())
          : DateTime.now(),
      updatedAt: json['updated_at'] != null
          ? DateTime.parse(json['updated_at'].toString())
          : null,
    );
  }

  Map<String, dynamic> toJson() => {
    'order_id': id,
    'order_code': code,
    'customer_id': customerId,
    'customer_name': customerName,
    'items': items.map((item) => item.toJson()).toList(),
    'subtotal': subtotal,
    'delivery_fee': deliveryFee,
    'total': total,
    'order_status': status,
    'delivery_address': deliveryAddress,
    'rider_name': riderName,
    'rider_phone': riderPhone,
    'created_at': createdAt.toIso8601String(),
    'updated_at': updatedAt?.toIso8601String(),
  };

  @override
  String toString() => 'OrderModel(id: $id, code: $code, status: $status, rider: $riderName)';
}

class OrderItemModel {
  final String id;
  final String productId;
  final String productName;
  final double productPrice;
  final int quantity;

  OrderItemModel({
    required this.id,
    required this.productId,
    required this.productName,
    required this.productPrice,
    required this.quantity,
  });

  double get totalPrice => productPrice * quantity;

  factory OrderItemModel.fromJson(Map<String, dynamic> json) {
    return OrderItemModel(
      id: json['id']?.toString() ?? '',
      productId: json['prod_id']?.toString() ?? json['product_id']?.toString() ?? '',
      productName: json['prod_name']?.toString() ?? json['product_name']?.toString() ?? '',
      productPrice: double.tryParse(json['prod_price']?.toString() ?? json['product_price']?.toString() ?? '0') ?? 0.0,
      quantity: int.tryParse(json['prod_qty']?.toString() ?? json['quantity']?.toString() ?? '0') ?? 0,
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'prod_id': productId,
    'prod_name': productName,
    'prod_price': productPrice,
    'prod_qty': quantity,
  };
}
