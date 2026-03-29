/// lib/services/profile_service.dart
library;

import 'package:dio/dio.dart';
import '../config/app_config.dart';
import '../models/auth/user_model.dart';
import 'api_service.dart';
import 'local_storage_service.dart';

class ProfileService {
  final ApiService _apiService = ApiService();

  /// Get customer profile
  Future<UserModel?> getProfile(String customerId) async {
    try {
      final response = await _apiService.get(
        AppConfig.getProfileEndpoint,
        queryParameters: {'customer_id': customerId},
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        if (data['success'] == true && data['data'] != null) {
          return UserModel.fromJson(data['data']);
        }
      }
      return null;
    } on DioException catch (e) {
      print('Error getting profile: ${ApiService.handleError(e)}');
      return null;
    }
  }

  /// Update customer profile with address
  Future<bool> updateProfile({
    required String customerId,
    String? name,
    String? email,
    String? phone,
    String? address,
  }) async {
    try {
      final data = {
        'customer_id': customerId,
        if (name != null) 'name': name,
        if (email != null) 'email': email,
        if (phone != null) 'phone': phone,
        if (address != null) 'address': address,
      };

      final response = await _apiService.post(
        AppConfig.getProfileEndpoint,
        data: data,
      );

      if (response.statusCode == 200) {
        final responseData = response.data as Map<String, dynamic>;
        if (responseData['success'] == true) {
          // Update local storage if user data exists
          final user = LocalStorageService.getUser();
          if (user != null) {
            final updatedUser = user.copyWith(
              name: name ?? user.name,
              email: email ?? user.email,
              phone: phone ?? user.phone,
              address: address ?? user.address,
            );
            await LocalStorageService.saveUser(updatedUser);
          }
          return true;
        }
      }
      return false;
    } on DioException catch (e) {
      print('Error updating profile: ${ApiService.handleError(e)}');
      return false;
    }
  }

  /// Update only address
  Future<bool> updateAddress({
    required String customerId,
    required String address,
  }) async {
    return updateProfile(customerId: customerId, address: address);
  }
}
