/// lib/services/rider_service.dart
library;

import 'package:dio/dio.dart';
import '../config/app_config.dart';
import '../models/rider_model.dart';
import '../models/order_tracking_model.dart';
import 'api_service.dart';

class RiderService {
  final ApiService _apiService = ApiService();

  /// Get all available riders
  Future<List<RiderModel>> getAvailableRiders() async {
    try {
      final response = await _apiService.get(
        AppConfig.ridersEndpoint,
        queryParameters: {'action': 'available'},
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        if (data['success'] == true && data['data'] is List) {
          return (data['data'] as List)
              .map((rider) => RiderModel.fromJson(rider))
              .toList();
        }
      }
      return [];
    } on DioException catch (e) {
      print('Error getting riders: ${ApiService.handleError(e)}');
      return [];
    }
  }

  /// Get rider details by ID
  Future<RiderModel?> getRiderDetails(String riderId) async {
    try {
      final response = await _apiService.get(
        AppConfig.ridersEndpoint,
        queryParameters: {'rider_id': riderId},
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        if (data['success'] == true && data['data'] != null) {
          return RiderModel.fromJson(data['data']);
        }
      }
      return null;
    } on DioException catch (e) {
      print('Error getting rider: ${ApiService.handleError(e)}');
      return null;
    }
  }

  /// Assign rider to order
  Future<bool> assignRiderToOrder({
    required String orderId,
    required String riderId,
  }) async {
    try {
      final response = await _apiService.post(
        AppConfig.ridersEndpoint,
        data: {
          'action': 'assign',
          'order_id': orderId,
          'rider_id': riderId,
        },
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        return data['success'] == true;
      }
      return false;
    } on DioException catch (e) {
      print('Error assigning rider: ${ApiService.handleError(e)}');
      return false;
    }
  }

  /// Track order with rider information
  Future<OrderTrackingModel?> trackOrder(String orderId) async {
    try {
      final response = await _apiService.get(
        AppConfig.trackOrderEndpoint,
        queryParameters: {'order_id': orderId},
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        if (data['success'] == true && data['data'] != null) {
          return OrderTrackingModel.fromJson(data['data']);
        }
      }
      return null;
    } on DioException catch (e) {
      print('Error tracking order: ${ApiService.handleError(e)}');
      return null;
    }
  }

  /// Update tracking location (for rider app)
  Future<bool> updateTrackingLocation({
    required String orderId,
    String? riderId,
    required double latitude,
    required double longitude,
    String? status,
  }) async {
    try {
      final response = await _apiService.post(
        AppConfig.trackOrderEndpoint,
        data: {
          'action': 'update_location',
          'order_id': orderId,
          'rider_id': riderId,
          'latitude': latitude,
          'longitude': longitude,
          'status': status ?? 'In Progress',
        },
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        return data['success'] == true;
      }
      return false;
    } on DioException catch (e) {
      print('Error updating location: ${ApiService.handleError(e)}');
      return false;
    }
  }
}
