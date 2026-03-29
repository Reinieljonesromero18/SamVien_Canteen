/// lib/models/cart/cart_item_model.dart
library;

import '../product/product_model.dart';

class CartItemModel {
  final String id;
  final ProductModel product;
  int quantity;
  final DateTime addedAt;

  CartItemModel({
    required this.id,
    required this.product,
    this.quantity = 1,
    required this.addedAt,
  });

  /// Total price for this item (price × quantity)
  double get totalPrice => product.price * quantity;

  /// Increment quantity
  void increment() {
    quantity++;
  }

  /// Decrement quantity
  void decrement() {
    if (quantity > 1) {
      quantity--;
    }
  }

  /// Convert to JSON
  Map<String, dynamic> toJson() => {
    'id': id,
    'product': product.toJson(),
    'quantity': quantity,
    'added_at': addedAt.toIso8601String(),
  };

  /// Copy with new values
  CartItemModel copyWith({
    String? id,
    ProductModel? product,
    int? quantity,
    DateTime? addedAt,
  }) {
    return CartItemModel(
      id: id ?? this.id,
      product: product ?? this.product,
      quantity: quantity ?? this.quantity,
      addedAt: addedAt ?? this.addedAt,
    );
  }

  @override
  String toString() => 'CartItemModel(id: $id, product: ${product.name}, quantity: $quantity)';
}
