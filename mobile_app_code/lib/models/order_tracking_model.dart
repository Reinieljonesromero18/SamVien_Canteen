/// lib/models/order_tracking_model.dart
library;

class OrderTrackingModel {
  final String orderId;
  final String orderCode;
  final String customerName;
  final String? customerAddress;
  final String status; // Preparing, Ready, Out for Delivery, Delivered
  final LocationModel? deliveryLocation;
  final RiderInfoModel? rider;
  final LocationModel? currentLocation;
  final DateTime createdAt;

  OrderTrackingModel({
    required this.orderId,
    required this.orderCode,
    required this.customerName,
    this.customerAddress,
    required this.status,
    this.deliveryLocation,
    this.rider,
    this.currentLocation,
    required this.createdAt,
  });

  factory OrderTrackingModel.fromJson(Map<String, dynamic> json) {
    return OrderTrackingModel(
      orderId: json['order_id']?.toString() ?? '',
      orderCode: json['order_code']?.toString() ?? '',
      customerName: json['customer_name']?.toString() ?? '',
      customerAddress: json['customer_address']?.toString(),
      status: json['status']?.toString() ?? 'Preparing',
      deliveryLocation: json['delivery_location'] != null 
          ? LocationModel.fromJson(json['delivery_location'])
          : null,
      rider: json['rider'] != null 
          ? RiderInfoModel.fromJson(json['rider'])
          : null,
      currentLocation: json['current_location'] != null 
          ? LocationModel.fromJson(json['current_location'])
          : null,
      createdAt: json['created_at'] != null 
          ? DateTime.parse(json['created_at'].toString())
          : DateTime.now(),
    );
  }

  Map<String, dynamic> toJson() => {
    'order_id': orderId,
    'order_code': orderCode,
    'customer_name': customerName,
    'customer_address': customerAddress,
    'status': status,
    'delivery_location': deliveryLocation?.toJson(),
    'rider': rider?.toJson(),
    'current_location': currentLocation?.toJson(),
    'created_at': createdAt.toIso8601String(),
  };

  @override
  String toString() => 'OrderTracking(id: $orderId, status: $status)';
}

class LocationModel {
  final double latitude;
  final double longitude;
  final String? status;
  final DateTime? updatedAt;

  LocationModel({
    required this.latitude,
    required this.longitude,
    this.status,
    this.updatedAt,
  });

  factory LocationModel.fromJson(Map<String, dynamic> json) {
    return LocationModel(
      latitude: double.tryParse(json['latitude']?.toString() ?? '0') ?? 0.0,
      longitude: double.tryParse(json['longitude']?.toString() ?? '0') ?? 0.0,
      status: json['status']?.toString(),
      updatedAt: json['updated_at'] != null ? DateTime.parse(json['updated_at'].toString()) : null,
    );
  }

  Map<String, dynamic> toJson() => {
    'latitude': latitude,
    'longitude': longitude,
    'status': status,
    'updated_at': updatedAt?.toIso8601String(),
  };
}

class RiderInfoModel {
  final String id;
  final String name;
  final String phone;
  final String status;
  final LocationModel? currentLocation;
  final double rating;

  RiderInfoModel({
    required this.id,
    required this.name,
    required this.phone,
    required this.status,
    this.currentLocation,
    required this.rating,
  });

  factory RiderInfoModel.fromJson(Map<String, dynamic> json) {
    return RiderInfoModel(
      id: json['id']?.toString() ?? '',
      name: json['name']?.toString() ?? '',
      phone: json['phone']?.toString() ?? '',
      status: json['status']?.toString() ?? 'Available',
      currentLocation: json['current_location'] != null 
          ? LocationModel.fromJson(json['current_location'])
          : null,
      rating: double.tryParse(json['rating']?.toString() ?? '0.0') ?? 0.0,
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'phone': phone,
    'status': status,
    'current_location': currentLocation?.toJson(),
    'rating': rating,
  };
}
