/// lib/services/auth_service.dart - Authentication Business Logic
library;

import 'package:dio/dio.dart';
import 'dart:io';
import '../config/app_config.dart';
import '../models/auth/user_model.dart';
import 'api_service.dart';
import 'local_storage_service.dart';

class AuthService {
  final ApiService _apiService = ApiService();

  /// Login user with email and password
  Future<AuthResponse> login({
    required String email,
    required String password,
  }) async {
    try {
      final response = await _apiService.post(
        AppConfig.loginEndpoint,
        data: {
          'email': email,
          'password': password,
        },
      );

      // Check response
      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        
        if (data['success'] == true) {
          // Save token
          final token = data['token']?.toString();
          if (token != null) {
            await LocalStorageService.saveToken(token);
          }

          // Save user
          final userData = data['user'] as Map<String, dynamic>;
          final user = UserModel.fromJson(userData);
          await LocalStorageService.saveUser(user);

          return AuthResponse(
            success: true,
            message: data['message']?.toString() ?? 'Login successful',
            user: user,
          );
        }
      }

      return AuthResponse(
        success: false,
        message: response.data['message']?.toString() ?? 'Login failed',
      );
    } on DioException catch (e) {
      return AuthResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Register new customer
  Future<AuthResponse> register({
    required String name,
    required String email,
    required String phone,
    required String password,
    required String confirmPassword,
  }) async {
    try {
      // Validate inputs
      if (password != confirmPassword) {
        return AuthResponse(
          success: false,
          message: 'Passwords do not match',
        );
      }

      final response = await _apiService.post(
        AppConfig.registerEndpoint,
        data: {
          'name': name,
          'email': email,
          'phoneno': phone,
          'password': password,
        },
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final data = response.data as Map<String, dynamic>;
        
        if (data['success'] == true) {
          return AuthResponse(
            success: true,
            message: data['message']?.toString() ?? 'Registration successful',
          );
        }
      }

      return AuthResponse(
        success: false,
        message: response.data['message']?.toString() ?? 'Registration failed',
      );
    } on DioException catch (e) {
      return AuthResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Logout user
  Future<void> logout() async {
    try {
      await LocalStorageService.clearAuthData();
    } catch (e) {
      print('Error during logout: $e');
      // Still clear local data even if API call fails
      await LocalStorageService.clearAuthData();
    }
  }

  /// Check if user is authenticated
  bool isAuthenticated() {
    return LocalStorageService.isAuthenticated();
  }

  /// Get current user
  UserModel? getCurrentUser() {
    return LocalStorageService.getUser();
  }

  /// Refresh user token (if backend supports it)
  Future<AuthResponse> refreshToken() async {
    try {
      final token = await LocalStorageService.getToken();
      if (token == null) {
        return AuthResponse(
          success: false,
          message: 'No token found',
        );
      }

      // Call refresh endpoint if your backend supports it
      // For now, we'll just return success if token exists
      return AuthResponse(
        success: true,
        message: 'Token refreshed',
      );
    } catch (e) {
      return AuthResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Update user profile
  Future<AuthResponse> updateProfile({
    required String userId,
    required String name,
    required String email,
    required String phone,
    String? address,
    File? profileImage,
  }) async {
    try {
      final token = await LocalStorageService.getToken();
      if (token == null) {
        return AuthResponse(
          success: false,
          message: 'User not authenticated',
        );
      }

      // Create form data for file upload
      FormData formData = FormData.fromMap({
        'customer_id': userId,
        'name': name,
        'email': email,
        'phoneno': phone,
        if (address != null && address.isNotEmpty) 'address': address,
      });

      // Add profile image if selected
      if (profileImage != null) {
        formData.files.add(
          MapEntry(
            'profile_picture',
            await MultipartFile.fromFile(
              profileImage.path,
              filename: 'profile_${DateTime.now().millisecondsSinceEpoch}.jpg',
            ),
          ),
        );
      }

      final response = await _apiService.postFormData(
        '/api/auth/update-profile',
        data: formData,
        token: token,
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final data = response.data as Map<String, dynamic>;

        if (data['success'] == true) {
          final userData = data['user'] as Map<String, dynamic>;
          final user = UserModel.fromJson(userData);

          // Update local storage
          await LocalStorageService.saveUser(user);

          return AuthResponse(
            success: true,
            message: data['message']?.toString() ?? 'Profile updated successfully',
            user: user,
          );
        }
      }

      return AuthResponse(
        success: false,
        message: response.data['message']?.toString() ?? 'Failed to update profile',
      );
    } on DioException catch (e) {
      return AuthResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Change password
  Future<AuthResponse> changePassword({
    required String userId,
    required String currentPassword,
    required String newPassword,
  }) async {
    try {
      final token = await LocalStorageService.getToken();
      if (token == null) {
        return AuthResponse(
          success: false,
          message: 'User not authenticated',
        );
      }

      final response = await _apiService.post(
        '/api/auth/change-password',
        data: {
          'customer_id': userId,
          'current_password': currentPassword,
          'new_password': newPassword,
        },
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
          },
        ),
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final data = response.data as Map<String, dynamic>;

        if (data['success'] == true) {
          return AuthResponse(
            success: true,
            message: data['message']?.toString() ?? 'Password changed successfully',
          );
        }
      }

      return AuthResponse(
        success: false,
        message: response.data['message']?.toString() ?? 'Failed to change password',
      );
    } on DioException catch (e) {
      return AuthResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }
}

/// Response model for auth operations
class AuthResponse {
  final bool success;
  final String message;
  final UserModel? user;

  AuthResponse({
    required this.success,
    required this.message,
    this.user,
  });
}
