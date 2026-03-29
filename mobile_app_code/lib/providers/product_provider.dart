/// lib/providers/product_provider.dart - Product State Management
library;

import 'package:flutter/material.dart';
import '../models/product/product_model.dart';
import '../models/product/category_model.dart';
import '../services/product_service.dart';

class ProductProvider extends ChangeNotifier {
  final ProductService _productService = ProductService();

  // State variables
  List<ProductModel> _allProducts = [];
  List<ProductModel> _displayedProducts = [];
  List<CategoryModel> _categories = [];
  CategoryModel? _selectedCategory;
  bool _isLoading = false;
  String? _errorMessage;

  // Getters
  List<ProductModel> get allProducts => _allProducts;
  List<ProductModel> get displayedProducts => _displayedProducts;
  List<CategoryModel> get categories => _categories;
  CategoryModel? get selectedCategory => _selectedCategory;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;

  /// Fetch all products and categories
  Future<void> loadInitialData() async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      // Fetch categories
      final catResponse = await _productService.getCategories();
      if (catResponse.success) {
        _categories = catResponse.categories;
      }

      // Fetch products
      final prodResponse = await _productService.getProducts();
      if (prodResponse.success) {
        _allProducts = prodResponse.products;
        _displayedProducts = _allProducts;
      } else {
        _errorMessage = prodResponse.message;
      }
    } catch (e) {
      _errorMessage = 'Failed to load products: ${e.toString()}';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Filter products by category
  Future<void> filterByCategory(CategoryModel category) async {
    try {
      _isLoading = true;
      _selectedCategory = category;
      notifyListeners();

      final response = await _productService.getProducts(categoryId: category.id);
      if (response.success) {
        _displayedProducts = response.products;
        _errorMessage = null;
      } else {
        _errorMessage = response.message;
      }
    } catch (e) {
      _errorMessage = 'Failed to filter products: ${e.toString()}';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Show all products
  void showAllProducts() {
    _selectedCategory = null;
    _displayedProducts = _allProducts;
    notifyListeners();
  }

  /// Search products
  Future<void> searchProducts(String query) async {
    if (query.isEmpty) {
      showAllProducts();
      return;
    }

    try {
      _isLoading = true;
      notifyListeners();

      final response = await _productService.searchProducts(query);
      if (response.success) {
        _displayedProducts = response.products;
        _errorMessage = null;
      } else {
        _errorMessage = response.message;
      }
    } catch (e) {
      _errorMessage = 'Search failed: ${e.toString()}';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Refresh products
  Future<void> refreshProducts() async {
    if (_selectedCategory != null) {
      await filterByCategory(_selectedCategory!);
    } else {
      await loadInitialData();
    }
  }

  /// Get product by id
  ProductModel? getProductById(String productId) {
    try {
      return _allProducts.firstWhere((p) => p.id == productId);
    } catch (e) {
      return null;
    }
  }

  /// Clear error
  void clearError() {
    _errorMessage = null;
    notifyListeners();
  }
}
