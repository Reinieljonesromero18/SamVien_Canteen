/// lib/providers/auth_provider.dart - Authentication State Management
library;

import 'package:flutter/material.dart';
import '../models/auth/user_model.dart';
import '../services/auth_service.dart';
import '../services/local_storage_service.dart';

class AuthProvider extends ChangeNotifier {
  final AuthService _authService = AuthService();
  
  // State variables
  UserModel? _user;
  String? _token;
  bool _isAuthenticated = false;
  bool _isLoading = false;
  bool _isInitializing = true;
  String? _errorMessage;

  // Getters
  UserModel? get user => _user;
  String? get token => _token;
  bool get isAuthenticated => _isAuthenticated;
  bool get isLoading => _isLoading;
  bool get isInitializing => _isInitializing;
  String? get errorMessage => _errorMessage;

  /// Initialize auth state on app startup
  AuthProvider() {
    _initializeAuth();
  }

  Future<void> _initializeAuth() async {
    try {
      _isInitializing = true;
      notifyListeners();

      // Check if user is already logged in
      final token = await LocalStorageService.getToken();
      final user = LocalStorageService.getUser();

      if (token != null && token.isNotEmpty && user != null) {
        _token = token;
        _user = user;
        _isAuthenticated = true;
      }
    } catch (e) {
      print('Error initializing auth: $e');
      _errorMessage = 'Failed to initialize authentication';
    } finally {
      _isInitializing = false;
      notifyListeners();
    }
  }

  /// Login user
  Future<bool> login({
    required String email,
    required String password,
  }) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final response = await _authService.login(
        email: email,
        password: password,
      );

      print('🔐 [AUTH PROVIDER] Login response: success=${response.success}, user=${response.user?.name}, message=${response.message}');

      if (response.success && response.user != null) {
        _user = response.user;
        _token = await LocalStorageService.getToken();
        _isAuthenticated = true;
        _errorMessage = null;
        _isLoading = false;
        print('🔐 [AUTH] Login successful - isAuthenticated: $_isAuthenticated, user: ${_user?.name}');
        print('   Token saved: ${_token?.isNotEmpty ?? false}');
        notifyListeners();
        return true;
      } else {
        _isLoading = false;
        _errorMessage = response.message;
        _isAuthenticated = false;
        print('🔐 [AUTH] Login failed - ${response.message}');
        notifyListeners();
        return false;
      }
    } catch (e) {
      _isLoading = false;
      _errorMessage = 'Login failed: ${e.toString()}';
      _isAuthenticated = false;
      print('🔐 [AUTH] Login error: $e');
      notifyListeners();
      return false;
    }
  }

  /// Register new user
  Future<bool> register({
    required String name,
    required String email,
    required String phone,
    required String password,
    required String confirmPassword,
  }) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final response = await _authService.register(
        name: name,
        email: email,
        phone: phone,
        password: password,
        confirmPassword: confirmPassword,
      );

      if (response.success) {
        _errorMessage = null;
        _isLoading = false;
        notifyListeners();
        return true;
      } else {
        _errorMessage = response.message;
        _isLoading = false;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _errorMessage = 'Registration failed: ${e.toString()}';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  /// Logout user
  Future<void> logout() async {
    try {
      _isLoading = true;
      notifyListeners();

      await _authService.logout();
      
      // Clear state
      _user = null;
      _token = null;
      _isAuthenticated = false;
      _errorMessage = null;
    } catch (e) {
      _errorMessage = 'Logout failed: ${e.toString()}';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Update user profile locally
  void updateUser(UserModel user) {
    _user = user;
    notifyListeners();
  }

  /// Update user profile from auth service
  void updateUserProfile(UserModel user) {
    _user = user;
    notifyListeners();
  }

  /// Clear error message
  void clearError() {
    _errorMessage = null;
    notifyListeners();
  }
}
