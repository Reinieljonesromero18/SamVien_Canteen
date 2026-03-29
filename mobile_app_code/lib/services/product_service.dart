/// lib/services/product_service.dart - Product Operations
library;

import 'package:dio/dio.dart';
import '../config/app_config.dart';
import '../models/product/product_model.dart';
import '../models/product/category_model.dart';
import 'api_service.dart';

class ProductService {
  final ApiService _apiService = ApiService();

  /// Get all products or by category
  Future<ProductResponse> getProducts({String? categoryId}) async {
    try {
      final queryParams = categoryId != null ? {'category_id': categoryId} : null;

      final response = await _apiService.get(
        AppConfig.productsEndpoint,
        queryParameters: queryParams,
      );

      if (response.statusCode == 200) {
        final data = response.data;
        
        // Handle array response
        List<ProductModel> products = [];
        if (data is List) {
          products = (data)
              .map((item) => ProductModel.fromJson(item as Map<String, dynamic>))
              .toList();
        } else if (data is Map && data['products'] is List) {
          // Handle wrapped response with 'products' key
          products = (data['products'] as List)
              .map((item) => ProductModel.fromJson(item as Map<String, dynamic>))
              .toList();
        } else if (data is Map && data['data'] is List) {
          // Handle alternative wrapped response
          products = (data['data'] as List)
              .map((item) => ProductModel.fromJson(item as Map<String, dynamic>))
              .toList();
        }

        return ProductResponse(
          success: true,
          message: 'Products fetched successfully',
          products: products,
        );
      }

      return ProductResponse(
        success: false,
        message: 'Failed to fetch products',
      );
    } on DioException catch (e) {
      return ProductResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Get all categories
  Future<CategoryResponse> getCategories() async {
    try {
      final response = await _apiService.get(
        AppConfig.categoriesEndpoint,
      );

      if (response.statusCode == 200) {
        final data = response.data;
        
        List<CategoryModel> categories = [];
        if (data is List) {
          categories = (data)
              .map((item) => CategoryModel.fromJson(item as Map<String, dynamic>))
              .toList();
        } else if (data is Map && data['categories'] is List) {
          // Handle wrapped response with 'categories' key
          categories = (data['categories'] as List)
              .map((item) => CategoryModel.fromJson(item as Map<String, dynamic>))
              .toList();
        } else if (data is Map && data['data'] is List) {
          // Handle alternative wrapped response
          categories = (data['data'] as List)
              .map((item) => CategoryModel.fromJson(item as Map<String, dynamic>))
              .toList();
        }

        return CategoryResponse(
          success: true,
          message: 'Categories fetched successfully',
          categories: categories,
        );
      }

      return CategoryResponse(
        success: false,
        message: 'Failed to fetch categories',
      );
    } on DioException catch (e) {
      return CategoryResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }

  /// Search products by name
  Future<ProductResponse> searchProducts(String query) async {
    try {
      final response = await _apiService.get(
        AppConfig.productsEndpoint,
        queryParameters: {'search': query},
      );

      if (response.statusCode == 200) {
        final data = response.data;
        
        List<ProductModel> products = [];
        if (data is List) {
          products = (data)
              .map((item) => ProductModel.fromJson(item as Map<String, dynamic>))
              .toList();
        } else if (data is Map && data['data'] is List) {
          products = (data['data'] as List)
              .map((item) => ProductModel.fromJson(item as Map<String, dynamic>))
              .toList();
        }

        // Filter by search query client-side
        products = products
            .where((product) =>
                product.name.toLowerCase().contains(query.toLowerCase()))
            .toList();

        return ProductResponse(
          success: true,
          message: 'Search completed',
          products: products,
        );
      }

      return ProductResponse(
        success: false,
        message: 'Search failed',
      );
    } on DioException catch (e) {
      return ProductResponse(
        success: false,
        message: ApiService.handleError(e),
      );
    }
  }
}

/// Product response model
class ProductResponse {
  final bool success;
  final String message;
  final List<ProductModel> products;

  ProductResponse({
    required this.success,
    required this.message,
    this.products = const [],
  });
}

/// Category response model
class CategoryResponse {
  final bool success;
  final String message;
  final List<CategoryModel> categories;

  CategoryResponse({
    required this.success,
    required this.message,
    this.categories = const [],
  });
}
