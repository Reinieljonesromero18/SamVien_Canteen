/// lib/services/local_storage_service.dart - SharedPreferences Wrapper
library;

import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';
import '../config/app_config.dart';
import '../models/auth/user_model.dart';

class LocalStorageService {
  static late SharedPreferences _prefs;

  /// Initialize shared preferences
  static Future<void> init() async {
    _prefs = await SharedPreferences.getInstance();
  }

  // ==================== TOKEN ====================
  static Future<void> saveToken(String token) async {
    await _prefs.setString(AppConfig.tokenKey, token);
  }

  static Future<String?> getToken() async {
    return _prefs.getString(AppConfig.tokenKey);
  }

  static Future<void> clearToken() async {
    await _prefs.remove(AppConfig.tokenKey);
  }

  // ==================== USER ====================
  static Future<void> saveUser(UserModel user) async {
    await _prefs.setString(AppConfig.userKey, jsonEncode(user.toJson()));
  }

  static UserModel? getUser() {
    final userJson = _prefs.getString(AppConfig.userKey);
    if (userJson != null) {
      try {
        return UserModel.fromJson(jsonDecode(userJson));
      } catch (e) {
        print('Error decoding user: $e');
        return null;
      }
    }
    return null;
  }

  static Future<void> clearUser() async {
    await _prefs.remove(AppConfig.userKey);
  }

  // ==================== CART ====================
  static Future<void> saveCart(List<Map<String, dynamic>> cartItems) async {
    await _prefs.setString(AppConfig.cartKey, jsonEncode(cartItems));
  }

  static List<Map<String, dynamic>> getCart() {
    final cartJson = _prefs.getString(AppConfig.cartKey);
    if (cartJson != null) {
      try {
        return List<Map<String, dynamic>>.from(jsonDecode(cartJson));
      } catch (e) {
        print('Error decoding cart: $e');
        return [];
      }
    }
    return [];
  }

  static Future<void> clearCart() async {
    await _prefs.remove(AppConfig.cartKey);
  }

  // ==================== CUSTOM KEY-VALUE ====================
  static Future<void> saveString(String key, String value) async {
    await _prefs.setString(key, value);
  }

  static String? getString(String key) {
    return _prefs.getString(key);
  }

  static Future<void> saveInt(String key, int value) async {
    await _prefs.setInt(key, value);
  }

  static int? getInt(String key) {
    return _prefs.getInt(key);
  }

  static Future<void> saveBool(String key, bool value) async {
    await _prefs.setBool(key, value);
  }

  static bool? getBool(String key) {
    return _prefs.getBool(key);
  }

  static Future<void> remove(String key) async {
    await _prefs.remove(key);
  }

  // ==================== CLEAR ALL ====================
  static Future<void> clearAllData() async {
    await _prefs.clear();
  }

  // ==================== HELPER METHODS ====================
  static Future<void> clearAuthData() async {
    await clearToken();
    await clearUser();
  }

  static bool isAuthenticated() {
    return _prefs.containsKey(AppConfig.tokenKey) && 
           _prefs.getString(AppConfig.tokenKey)!.isNotEmpty;
  }
}
