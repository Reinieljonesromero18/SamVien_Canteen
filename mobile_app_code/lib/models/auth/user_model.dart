/// lib/models/auth/user_model.dart
library;

class UserModel {
  final String id;
  final String name;
  final String email;
  final String phone;
  final String? address;
  final String? profilePictureUrl;
  final String? role;
  final DateTime createdAt;

  UserModel({
    required this.id,
    required this.name,
    required this.email,
    required this.phone,
    this.address,
    this.profilePictureUrl,
    this.role,
    required this.createdAt,
  });

  /// Convert JSON to UserModel
  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id']?.toString() ?? json['customer_id']?.toString() ?? '',
      name: json['name']?.toString() ?? json['customer_name']?.toString() ?? 'User',
      email: json['email']?.toString() ?? json['customer_email']?.toString() ?? '',
      phone: json['phone']?.toString() ?? json['customer_phoneno']?.toString() ?? '',
      address: json['address']?.toString() ?? json['customer_address']?.toString(),
      profilePictureUrl: json['profile_picture']?.toString() ?? json['profilePictureUrl']?.toString(),
      role: json['role']?.toString(),
      createdAt: json['created_at'] != null 
          ? DateTime.parse(json['created_at'].toString())
          : DateTime.now(),
    );
  }

  /// Convert UserModel to JSON
  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'email': email,
    'phone': phone,
    'address': address,
    'profile_picture': profilePictureUrl,
    'role': role,
    'created_at': createdAt.toIso8601String(),
  };

  /// Copy with new values
  UserModel copyWith({
    String? id,
    String? name,
    String? email,
    String? phone,
    String? address,
    String? profilePictureUrl,
    String? role,
    DateTime? createdAt,
  }) {
    return UserModel(
      id: id ?? this.id,
      name: name ?? this.name,
      email: email ?? this.email,
      phone: phone ?? this.phone,
      address: address ?? this.address,
      profilePictureUrl: profilePictureUrl ?? this.profilePictureUrl,
      role: role ?? this.role,
      createdAt: createdAt ?? this.createdAt,
    );
  }

  @override
  String toString() => 'UserModel(id: $id, name: $name, email: $email, address: $address)';
}
