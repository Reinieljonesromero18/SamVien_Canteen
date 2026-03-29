/// lib/services/order_service.dart - Order Operations
library;

import 'package:dio/dio.dart';
import '../config/app_config.dart';
import '../models/order/order_model.dart';
import 'api_service.dart';

class OrderService {
  final ApiService _apiService = ApiService();

  /// Create new order
  Future<OrderResponse> createOrder({
    required String customerId,
    required String customerName,
    required List<OrderItemData> items,
    required double subtotal,
    required double deliveryFee,
    required double total,
    required String deliveryAddress,
  }) async {
    try {
      final itemsJson = items
          .map((item) => {
                'product_id': item.productId,
                'product_name': item.productName,
                'product_price': item.productPrice,
                'product_qty': item.quantity,
              })
          .toList();

      final response = await _apiService.post(
        AppConfig.createOrderEndpoint,
        data: {
          'customer_id': customerId,
          'customer_name': customerName,
          'items': itemsJson,
          'subtotal': subtotal,
          'delivery_fee': deliveryFee,
          'total': total,
          'delivery_address': deliveryAddress,
          'order_status': 'Pending',
        },
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final data = response.data as Map<String, dynamic>;
        
        if (data['success'] == true) {
          final orderData = data['order'] as Map<String, dynamic>?;
          final order = orderData != null ? OrderModel.fromJson(orderData) : null;

          return OrderResponse(
            success: true,
            message: data['message']?.toString() ?? 'Order created successfully',
            order: order,
          );
        }
      }

      return OrderResponse(
        success: false,
        message: response.data['message']?.toString() ?? 'Failed to create order',
      );
    } on DioException catch (e) {
      return OrderResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Get customer orders
  Future<OrdersResponse> getCustomerOrders(String customerId) async {
    try {
      final response = await _apiService.get(
        AppConfig.ordersEndpoint,
        queryParameters: {'customer_id': customerId},
      );

      if (response.statusCode == 200) {
        final data = response.data;
        
        List<OrderModel> orders = [];
        if (data is List) {
          orders = (data)
              .map((item) => OrderModel.fromJson(item as Map<String, dynamic>))
              .toList();
        } else if (data is Map && data['data'] is List) {
          orders = (data['data'] as List)
              .map((item) => OrderModel.fromJson(item as Map<String, dynamic>))
              .toList();
        }

        // Sort by created_at descending
        orders.sort((a, b) => b.createdAt.compareTo(a.createdAt));

        return OrdersResponse(
          success: true,
          message: 'Orders fetched successfully',
          orders: orders,
        );
      }

      return OrdersResponse(
        success: false,
        message: 'Failed to fetch orders',
      );
    } on DioException catch (e) {
      return OrdersResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Track order status
  Future<OrderResponse> trackOrder(String orderId) async {
    try {
      final response = await _apiService.get(
        '${AppConfig.trackOrderEndpoint}?order_id=$orderId',
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        final orderData = data['order'] as Map<String, dynamic>?;
        
        if (orderData != null) {
          final order = OrderModel.fromJson(orderData);
          return OrderResponse(
            success: true,
            message: 'Order status fetched',
            order: order,
          );
        }
      }

      return OrderResponse(
        success: false,
        message: 'Failed to track order',
      );
    } on DioException catch (e) {
      return OrderResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Cancel order
  Future<OrderResponse> cancelOrder(String orderId) async {
    try {
      final response = await _apiService.post(
        '${AppConfig.ordersEndpoint}/cancel',
        data: {'order_id': orderId},
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        
        if (data['success'] == true) {
          return OrderResponse(
            success: true,
            message: data['message']?.toString() ?? 'Order cancelled',
          );
        }
      }

      return OrderResponse(
        success: false,
        message: 'Failed to cancel order',
      );
    } on DioException catch (e) {
      return OrderResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }
}

/// Order item data for creation
class OrderItemData {
  final String productId;
  final String productName;
  final double productPrice;
  final int quantity;

  OrderItemData({
    required this.productId,
    required this.productName,
    required this.productPrice,
    required this.quantity,
  });
}

/// Order response model
class OrderResponse {
  final bool success;
  final String message;
  final OrderModel? order;

  OrderResponse({
    required this.success,
    required this.message,
    this.order,
  });
}

/// Orders response model
class OrdersResponse {
  final bool success;
  final String message;
  final List<OrderModel> orders;

  OrdersResponse({
    required this.success,
    required this.message,
    this.orders = const [],
  });
}
