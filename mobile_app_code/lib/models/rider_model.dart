/// lib/models/rider_model.dart
library;

class RiderModel {
  final String id;
  final String name;
  final String phone;
  final String status; // Available or Busy
  final double? latitude;
  final double? longitude;
  final int totalDeliveries;
  final double rating;

  RiderModel({
    required this.id,
    required this.name,
    required this.phone,
    this.status = 'Available',
    this.latitude,
    this.longitude,
    this.totalDeliveries = 0,
    this.rating = 0.0,
  });

  factory RiderModel.fromJson(Map<String, dynamic> json) {
    return RiderModel(
      id: json['id']?.toString() ?? '',
      name: json['name']?.toString() ?? 'Unknown',
      phone: json['phone']?.toString() ?? '',
      status: json['status']?.toString() ?? 'Available',
      latitude: json['latitude'] != null ? double.tryParse(json['latitude'].toString()) : null,
      longitude: json['longitude'] != null ? double.tryParse(json['longitude'].toString()) : null,
      totalDeliveries: int.tryParse(json['deliveries']?.toString() ?? '0') ?? 0,
      rating: double.tryParse(json['rating']?.toString() ?? '0.0') ?? 0.0,
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'phone': phone,
    'status': status,
    'latitude': latitude,
    'longitude': longitude,
    'deliveries': totalDeliveries,
    'rating': rating,
  };

  @override
  String toString() => 'RiderModel(id: $id, name: $name, status: $status)';
}
