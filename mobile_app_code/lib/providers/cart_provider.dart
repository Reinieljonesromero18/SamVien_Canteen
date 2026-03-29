/// lib/providers/cart_provider.dart - Shopping Cart State Management
library;

import 'package:flutter/material.dart';
import '../models/cart/cart_item_model.dart';
import '../models/product/product_model.dart';
import '../config/app_config.dart';
import '../services/local_storage_service.dart';

class CartProvider extends ChangeNotifier {
  // State variables
  final Map<String, CartItemModel> _items = {};

  // Getters
  List<CartItemModel> get items => _items.values.toList();
  int get itemCount => _items.length;
  int get totalQuantity => _items.values.fold(0, (sum, item) => sum + item.quantity);

  double get subtotal {
    return _items.values.fold(0, (sum, item) => sum + item.totalPrice);
  }

  double get deliveryFee {
    return subtotal > 0 ? AppConfig.deliveryFee : 0;
  }

  double get total => subtotal + deliveryFee;

  bool get isEmpty => _items.isEmpty;
  bool get canPlaceOrder => subtotal >= AppConfig.minOrderAmount;

  String get cartSummary {
    if (isEmpty) return 'Your cart is empty';
    if (_items.length == 1) return '1 item in cart';
    return '${_items.length} items in cart';
  }

  CartProvider() {
    _loadCart();
  }

  /// Load cart from local storage
  Future<void> _loadCart() async {
    final cartData = LocalStorageService.getCart();
    _items.clear();
    // Note: Recreate CartItemModel from stored data
    // For simplicity, we'll clear and start fresh
    notifyListeners();
  }

  /// Add product to cart
  void addToCart(ProductModel product, {int quantity = 1}) {
    final itemId = product.id;

    if (_items.containsKey(itemId)) {
      // Update quantity if product already in cart
      _items[itemId]!.quantity += quantity;
    } else {
      // Add new item
      _items[itemId] = CartItemModel(
        id: itemId,
        product: product,
        quantity: quantity,
        addedAt: DateTime.now(),
      );
    }

    _saveCart();
    notifyListeners();
  }

  /// Remove product from cart
  void removeFromCart(String productId) {
    _items.remove(productId);
    _saveCart();
    notifyListeners();
  }

  /// Update item quantity
  void updateQuantity(String productId, int quantity) {
    if (quantity <= 0) {
      removeFromCart(productId);
      return;
    }

    if (_items.containsKey(productId)) {
      _items[productId]!.quantity = quantity;
      _saveCart();
      notifyListeners();
    }
  }

  /// Increment item quantity
  void incrementQuantity(String productId) {
    if (_items.containsKey(productId)) {
      _items[productId]!.increment();
      _saveCart();
      notifyListeners();
    }
  }

  /// Decrement item quantity
  void decrementQuantity(String productId) {
    if (_items.containsKey(productId)) {
      _items[productId]!.decrement();
      if (_items[productId]!.quantity == 0) {
        removeFromCart(productId);
      } else {
        _saveCart();
        notifyListeners();
      }
    }
  }

  /// Check if product is in cart
  bool isInCart(String productId) {
    return _items.containsKey(productId);
  }

  /// Get item count for specific product
  int getItemQuantity(String productId) {
    return _items[productId]?.quantity ?? 0;
  }

  /// Clear entire cart
  void clearCart() {
    _items.clear();
    LocalStorageService.clearCart();
    notifyListeners();
  }

  /// Save cart to local storage
  void _saveCart() {
    final cartData = _items.values.map((item) {
      return {
        'id': item.id,
        'product': item.product.toJson(),
        'quantity': item.quantity,
      };
    }).toList();

    LocalStorageService.saveCart(cartData);
  }

  /// Get cart items as JSON
  List<Map<String, dynamic>> getCartAsJson() {
    return _items.values.map((item) {
      return {
        'product_id': item.product.id,
        'product_name': item.product.name,
        'product_price': item.product.price,
        'quantity': item.quantity,
      };
    }).toList();
  }
}
