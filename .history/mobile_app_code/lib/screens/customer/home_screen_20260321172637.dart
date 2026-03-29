/// lib/screens/customer/home_screen.dart - Main Customer Dashboard
library;

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../config/app_constants.dart';
import '../../providers/auth_provider.dart';
import '../../providers/product_provider.dart';
import '../../providers/order_provider.dart';
import '../../providers/notification_provider.dart';
import '../../widgets/product_card.dart';
import '../../widgets/category_chip.dart';
import '../../widgets/custom_bottom_nav.dart';
import 'cart_screen.dart';
import 'order_history_screen.dart';
import 'profile_screen.dart';
import 'notification_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _currentTabIndex = 0;
  final _searchController = TextEditingController();

  @override
  void initState() {
    super.initState();
    print('🏠 [HOMESCREEN] initState called');
    // Load products if not already loaded
    Future.microtask(() {
      try {
        print('🏠 [HOMESCREEN] Loading products...');
        context.read<ProductProvider>().loadInitialData();
      } catch (e) {
        print('❌ [HOMESCREEN] Error loading products: $e');
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text('Error loading products: $e'),
              backgroundColor: Colors.red,
            ),
          );
        }
      }
    });
    
    // Load demo notifications for demonstration (with delay for UX)
    Future.delayed(const Duration(seconds: 2), () {
      if (mounted) {
        print('🔔 [HOMESCREEN] Loading demo notifications...');
        try {
          context.read<NotificationProvider>().simulateNotifications();
          print('✅ [HOMESCREEN] Demo notifications loaded successfully');
        } catch (e) {
          print('❌ [HOMESCREEN] Error loading demo notifications: $e');
        }
      }
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _onNavTap(int index) {
    // Map bottom nav indices to screen indices
    // Bottom nav: Home(0) -> Screen 0
    //             Orders(1) -> Screen 2
    //             Profile(2) -> Screen 3
    int screenIndex = index;
    if (index == 1) {
      screenIndex = 2; // Orders/Order History
    } else if (index == 2) {
      screenIndex = 3; // Profile
    }
    setState(() => _currentTabIndex = screenIndex);
  }

  int _getBottomNavIndex() {
    // Map screen index back to bottom nav index
    // Screen 0 -> Bottom Nav 0 (Home)
    // Screen 1 -> Bottom Nav 0 (Cart has no nav item, stay at Home)
    // Screen 2 -> Bottom Nav 1 (Orders)
    // Screen 3 -> Bottom Nav 2 (Profile)
    switch (_currentTabIndex) {
      case 0:
        return 0; // Home
      case 1:
        return 0; // Cart (no bottom nav item, default to Home)
      case 2:
        return 1; // Orders
      case 3:
        return 2; // Profile
      default:
        return 0;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(
        index: _currentTabIndex,
        children: [
          _buildHomeTab(),
          const CartScreen(),
          const OrderHistoryScreen(),
          const ProfileScreen(),
        ],
      ),
      bottomNavigationBar: CustomBottomNav(
        currentIndex: _getBottomNavIndex(),
        onTap: (index) {
          // Adjust index to match IndexedStack order
          // Top icons use indices 1, 2
          // Bottom nav uses different indices
          _onNavTap(index);
        },
      ),
    );
  }

  Widget _buildHomeTab() {
    return SafeArea(
      child: RefreshIndicator(
        onRefresh: () =>
            context.read<ProductProvider>().refreshProducts(),
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.md),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Logo at top center
                Align(
                  alignment: Alignment.center,
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(AppRadius.md),
                    child: Image.asset(
                      'assets/logos/favicon.png',
                      width: 80,
                      height: 80,
                      fit: BoxFit.contain,
                    ),
                  ),
                ),

                const SizedBox(height: AppSpacing.lg),

                // Header
                _buildHeader(),

                const SizedBox(height: AppSpacing.lg),

                // Search Bar
                _buildSearchBar(),

                const SizedBox(height: AppSpacing.lg),

                // Show search results or categories + products
                _searchController.text.isEmpty
                    ? Column(
                        children: [
                          // Categories
                          _buildCategories(),
                          const SizedBox(height: AppSpacing.lg),
                          // Products Grid
                          _buildProductsGrid(),
                        ],
                      )
                    : _buildSearchResults(),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader() {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Welcome!',
                style: Theme.of(context).textTheme.headlineSmall,
              ),
              Consumer<AuthProvider>(
                builder: (context, authProvider, _) {
                  return Text(
                    authProvider.user?.name ?? 'Guest',
                    style: const TextStyle(
                      fontFamily: 'Poppins',
                      fontSize: AppFontSizes.base,
                      color: AppColors.textSecondary,
                    ),
                  );
                },
              ),
            ],
          ),
        ),
        Row(
          children: [
            // Cart Icon
            GestureDetector(
              onTap: () {
                // Navigate to cart
                setState(() => _currentTabIndex = 1);
              },
              child: Container(
                width: 50,
                height: 50,
                decoration: BoxDecoration(
                  color: AppColors.primary.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(AppRadius.md),
                ),
                child: const Icon(Icons.shopping_cart_outlined),
              ),
            ),
            const SizedBox(width: AppSpacing.sm),
            // Notification Icon with Badge
            Consumer<NotificationProvider>(
              builder: (context, notifProvider, _) {
                return GestureDetector(
                  onTap: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => const NotificationScreen(),
                      ),
                    );
                  },
                  child: Stack(
                    children: [
                      Container(
                        width: 50,
                        height: 50,
                        decoration: BoxDecoration(
                          color: AppColors.primary.withOpacity(0.1),
                          borderRadius: BorderRadius.circular(AppRadius.md),
                        ),
                        child: const Icon(Icons.notifications_outlined),
                      ),
                      // Unread badge
                      if (notifProvider.unreadCount > 0)
                        Positioned(
                          top: -8,
                          right: -8,
                          child: Container(
                            width: 24,
                            height: 24,
                            decoration: const BoxDecoration(
                              shape: BoxShape.circle,
                              color: Colors.red,
                            ),
                            child: Center(
                              child: Text(
                                notifProvider.unreadCount > 99
                                    ? '99+'
                                    : notifProvider.unreadCount.toString(),
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w700,
                                  fontSize: AppFontSizes.xs,
                                ),
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                );
              },
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildSearchBar() {
    return TextField(
      controller: _searchController,
      onChanged: (value) {
        setState(() {
          // Rebuild UI to show/hide search results
        });
      },
      decoration: InputDecoration(
        hintText: 'Search by product name...',
        prefixIcon: const Icon(Icons.search),
        suffixIcon: _searchController.text.isNotEmpty
            ? IconButton(
                icon: const Icon(Icons.clear),
                onPressed: () {
                  _searchController.clear();
                  setState(() {});
                },
              )
            : null,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppRadius.full),
          borderSide: const BorderSide(color: AppColors.border),
        ),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: AppSpacing.md,
          vertical: AppSpacing.sm,
        ),
      ),
    );
  }

  Widget _buildCategories() {
    return Consumer<ProductProvider>(
      builder: (context, productProvider, _) {
        return Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Categories',
              style: Theme.of(context).textTheme.titleLarge,
            ),
            const SizedBox(height: AppSpacing.md),
            SizedBox(
              height: 50,
              child: ListView.builder(
                scrollDirection: Axis.horizontal,
                itemCount: productProvider.categories.length + 1,
                itemBuilder: (context, index) {
                  if (index == 0) {
                    return CategoryChip(
                      label: 'All',
                      isSelected: productProvider.selectedCategory == null,
                      onTap: () => productProvider.showAllProducts(),
                    );
                  }

                  final category = productProvider.categories[index - 1];
                  return CategoryChip(
                    label: category.name,
                    isSelected: productProvider.selectedCategory?.id == category.id,
                    onTap: () => productProvider.filterByCategory(category),
                  );
                },
              ),
            ),
          ],
        );
      },
    );
  }

  Widget _buildProductsGrid() {
    return Consumer<ProductProvider>(
      builder: (context, productProvider, _) {
        if (productProvider.isLoading) {
          return const Center(
            child: CircularProgressIndicator(),
          );
        }

        if (productProvider.errorMessage != null) {
          return Center(
            child: Column(
              children: [
                const Icon(Icons.error_outline, size: 48, color: AppColors.error),
                const SizedBox(height: AppSpacing.md),
                Text(productProvider.errorMessage!),
                const SizedBox(height: AppSpacing.md),
                ElevatedButton(
                  onPressed: () => productProvider.refreshProducts(),
                  child: const Text('Retry'),
                ),
              ],
            ),
          );
        }

        if (productProvider.displayedProducts.isEmpty) {
          return const Center(
            child: Column(
              children: [
                Icon(Icons.shopping_bag_outlined, size: 48, color: AppColors.textHint),
                SizedBox(height: AppSpacing.md),
                Text(
                  'No products found',
                  style: TextStyle(
                    color: AppColors.textSecondary,
                    fontSize: AppFontSizes.base,
                  ),
                ),
              ],
            ),
          );
        }

        return GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            childAspectRatio: 0.75,
            mainAxisSpacing: AppSpacing.md,
            crossAxisSpacing: AppSpacing.md,
          ),
          itemCount: productProvider.displayedProducts.length,
          itemBuilder: (context, index) {
            final product = productProvider.displayedProducts[index];
            return ProductCard(product: product);
          },
        );
      },
    );
  }

  Widget _buildSearchResults() {
    final searchQuery = _searchController.text.toLowerCase();
    
    return Consumer<ProductProvider>(
      builder: (context, productProvider, _) {
        // Filter products by name
        final results = productProvider.allProducts
            .where((product) =>
                product.name.toLowerCase().contains(searchQuery))
            .toList();

        if (results.isEmpty) {
          return Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                const SizedBox(height: AppSpacing.xl),
                Icon(
                  Icons.search_off,
                  size: 64,
                  color: AppColors.textSecondary.withOpacity(0.5),
                ),
                const SizedBox(height: AppSpacing.lg),
                Text(
                  'No products found',
                  style: Theme.of(context).textTheme.titleLarge,
                ),
                const SizedBox(height: AppSpacing.sm),
                Text(
                  'Try searching for different keywords',
                  style: const TextStyle(
                    color: AppColors.textSecondary,
                    fontSize: AppFontSizes.base,
                  ),
                ),
                const SizedBox(height: AppSpacing.xl),
              ],
            ),
          );
        }

        return Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Search Results (${results.length})',
              style: Theme.of(context).textTheme.titleLarge,
            ),
            const SizedBox(height: AppSpacing.md),
            GridView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 2,
                childAspectRatio: 0.75,
                mainAxisSpacing: AppSpacing.md,
                crossAxisSpacing: AppSpacing.md,
              ),
              itemCount: results.length,
              itemBuilder: (context, index) {
                final product = results[index];
                return ProductCard(product: product);
              },
            ),
          ],
        );
      },
    );
  }
}
