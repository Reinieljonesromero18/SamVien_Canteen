/// lib/providers/order_provider.dart - Order State Management
library;

import 'package:flutter/material.dart';
import '../models/order/order_model.dart';
import '../services/order_service.dart' show OrderService, OrderItemData, OrderResponse, OrdersResponse;

class OrderProvider extends ChangeNotifier {
  final OrderService _orderService = OrderService();

  // State variables
  List<OrderModel> _orders = [];
  OrderModel? _currentOrder;
  bool _isLoading = false;
  String? _errorMessage;

  // Getters
  List<OrderModel> get orders => _orders;
  OrderModel? get currentOrder => _currentOrder;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;

  /// Create new order
  Future<bool> createOrder({
    required String customerId,
    required String customerName,
    required List<OrderItemData> items,
    required double subtotal,
    required double deliveryFee,
    required double total,
    required String deliveryAddress,
  }) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final response = await _orderService.createOrder(
        customerId: customerId,
        customerName: customerName,
        items: items,
        subtotal: subtotal,
        deliveryFee: deliveryFee,
        total: total,
        deliveryAddress: deliveryAddress,
      );

      if (response.success && response.order != null) {
        _currentOrder = response.order;
        // Add to orders list
        _orders.insert(0, response.order!);
        _errorMessage = null;
        notifyListeners();
        return true;
      } else {
        _errorMessage = response.message;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _errorMessage = 'Failed to create order: ${e.toString()}';
      notifyListeners();
      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Fetch customer orders
  Future<void> loadCustomerOrders(String customerId) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final response = await _orderService.getCustomerOrders(customerId);

      if (response.success) {
        _orders = response.orders;
        _errorMessage = null;
      } else {
        _errorMessage = response.message;
        _orders = [];
      }
    } catch (e) {
      _errorMessage = 'Failed to load orders: ${e.toString()}';
      _orders = [];
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Track specific order
  Future<bool> trackOrder(String orderId) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final response = await _orderService.trackOrder(orderId);

      if (response.success && response.order != null) {
        _currentOrder = response.order;
        
        // Update in orders list
        final index = _orders.indexWhere((o) => o.id == orderId);
        if (index != -1) {
          _orders[index] = response.order!;
        }

        _errorMessage = null;
        notifyListeners();
        return true;
      } else {
        _errorMessage = response.message;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _errorMessage = 'Failed to track order: ${e.toString()}';
      notifyListeners();
      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Cancel order
  Future<bool> cancelOrder(String orderId) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final response = await _orderService.cancelOrder(orderId);

      if (response.success) {
        // Update order status locally
        final index = _orders.indexWhere((o) => o.id == orderId);
        if (index != -1) {
          final order = _orders[index];
          _orders[index] = OrderModel(
            id: order.id,
            code: order.code,
            customerId: order.customerId,
            customerName: order.customerName,
            items: order.items,
            subtotal: order.subtotal,
            deliveryFee: order.deliveryFee,
            total: order.total,
            status: 'Cancelled',
            deliveryAddress: order.deliveryAddress,
            createdAt: order.createdAt,
            updatedAt: DateTime.now(),
          );
        }

        _errorMessage = null;
        notifyListeners();
        return true;
      } else {
        _errorMessage = response.message;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _errorMessage = 'Failed to cancel order: ${e.toString()}';
      notifyListeners();
      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Get orders by status
  List<OrderModel> getOrdersByStatus(String status) {
    return _orders.where((order) => order.status == status).toList();
  }

  /// Refresh orders
  Future<void> refreshOrders(String customerId) async {
    await loadCustomerOrders(customerId);
  }

  /// Clear error
  void clearError() {
    _errorMessage = null;
    notifyListeners();
  }
}
