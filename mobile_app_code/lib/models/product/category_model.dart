/// lib/models/product/category_model.dart
library;

class CategoryModel {
  final String id;
  final String name;
  final String? description;
  final DateTime createdAt;

  CategoryModel({
    required this.id,
    required this.name,
    this.description,
    required this.createdAt,
  });

  factory CategoryModel.fromJson(Map<String, dynamic> json) {
    return CategoryModel(
      id: json['category_id']?.toString() ?? '',
      name: json['category_name']?.toString() ?? 'Uncategorized',
      description: json['category_desc']?.toString(),
      createdAt: json['created_at'] != null
          ? DateTime.parse(json['created_at'].toString())
          : DateTime.now(),
    );
  }

  Map<String, dynamic> toJson() => {
    'category_id': id,
    'category_name': name,
    'category_desc': description,
    'created_at': createdAt.toIso8601String(),
  };

  @override
  String toString() => 'CategoryModel(id: $id, name: $name)';
}
