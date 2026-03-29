/// lib/models/product/product_model.dart
library;

class ProductModel {
  final String id;
  final String code;
  final String name;
  final String? description;
  final double price;
  final String? categoryId;
  final String? categoryName;
  final int quantity;
  final String? imageUrl;
  final DateTime createdAt;

  ProductModel({
    required this.id,
    required this.code,
    required this.name,
    this.description,
    required this.price,
    this.categoryId,
    this.categoryName,
    required this.quantity,
    this.imageUrl,
    required this.createdAt,
  });

  factory ProductModel.fromJson(Map<String, dynamic> json) {
    return ProductModel(
      id: json['product_id']?.toString() ?? '',
      code: json['product_code']?.toString() ?? '',
      name: json['product_name']?.toString() ?? 'Unknown Product',
      description: json['product_desc']?.toString(),
      price: double.tryParse(json['product_price']?.toString() ?? '0') ?? 0.0,
      categoryId: json['category_id']?.toString(),
      categoryName: json['category_name']?.toString(),
      quantity: int.tryParse(json['product_quantity']?.toString() ?? '0') ?? 0,
      imageUrl: json['product_image']?.toString(),
      createdAt: json['created_at'] != null
          ? DateTime.parse(json['created_at'].toString())
          : DateTime.now(),
    );
  }

  Map<String, dynamic> toJson() => {
    'product_id': id,
    'product_code': code,
    'product_name': name,
    'product_desc': description,
    'product_price': price,
    'category_id': categoryId,
    'category_name': categoryName,
    'product_quantity': quantity,
    'product_image': imageUrl,
    'created_at': createdAt.toIso8601String(),
  };

  bool get isAvailable => quantity > 0;

  ProductModel copyWith({
    String? id,
    String? code,
    String? name,
    String? description,
    double? price,
    String? categoryId,
    String? categoryName,
    int? quantity,
    String? imageUrl,
    DateTime? createdAt,
  }) {
    return ProductModel(
      id: id ?? this.id,
      code: code ?? this.code,
      name: name ?? this.name,
      description: description ?? this.description,
      price: price ?? this.price,
      categoryId: categoryId ?? this.categoryId,
      categoryName: categoryName ?? this.categoryName,
      quantity: quantity ?? this.quantity,
      imageUrl: imageUrl ?? this.imageUrl,
      createdAt: createdAt ?? this.createdAt,
    );
  }

  @override
  String toString() => 'ProductModel(id: $id, name: $name, price: $price)';
}
