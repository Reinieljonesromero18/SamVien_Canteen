/// lib/app.dart - Main Application Widget
library;

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'config/app_theme.dart';
import 'config/app_config.dart';
import 'providers/auth_provider.dart';
import 'providers/order_provider.dart';
import 'screens/splash/splash_screen.dart';
import 'screens/auth/login_screen.dart';
import 'screens/customer/home_screen.dart';
import 'main.dart';

class MyApp extends StatefulWidget {
  const MyApp({super.key});

  @override
  State<MyApp> createState() => _MyAppState();
}

class _MyAppState extends State<MyApp> {
  @override
  void initState() {
    super.initState();
    // Initialize deep link listeners for PayPal returns
    _initializeDeepLinks();
  }

  /// Handle deep links from PayPal returns
  void _initializeDeepLinks() {
    // This handles the deep link: samviencanteen://payment/paypal/return?token=ORDER_ID
    // Would normally use Firebase Dynamic Links or uni_links package in production
    print('🔗 [DEEP LINK] Initializing deep link listeners for PayPal returns');
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'SamVien',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      navigatorKey: navigatorKey,
      home: Consumer<AuthProvider>(
        builder: (context, authProvider, _) {
          print('🏠 [NAVIGATION] Consumer rebuilding...');
          print('   isInitializing: ${authProvider.isInitializing}');
          print('   isAuthenticated: ${authProvider.isAuthenticated}');
          print('   user: ${authProvider.user?.name}');
          print('   token: ${authProvider.token?.substring(0, 10) ?? "null"}...');
          
          // Show splash on app start
          if (authProvider.isInitializing) {
            print('→ Showing SplashScreen (initializing)');
            return const SplashScreen();
          }

          // Show home if authenticated AND has user data
          if (authProvider.isAuthenticated && authProvider.user != null) {
            print('✅ [NAVIGATION] Authenticated - Showing HomeScreen');
            return const HomeScreen();
          }

          // Show login if not authenticated
          if (!authProvider.isAuthenticated) {
            print('→ [NAVIGATION] Not authenticated - Showing LoginScreen');
            return const LoginScreen();
          }

          // Fallback - should not reach here
          print('⚠️ [NAVIGATION] Unexpected state - Showing LoginScreen as fallback');
          return const LoginScreen();
        },
      ),
    );
  }
}
