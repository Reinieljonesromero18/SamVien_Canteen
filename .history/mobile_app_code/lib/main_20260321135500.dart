/// lib/main.dart - App Entry Point
library;

import 'package:flutter/material.dart';
import 'package:flutter_dotenv/flutter_dotenv.dart';
import 'package:provider/provider.dart';
import 'app.dart';
import 'providers/auth_provider.dart';
import 'providers/product_provider.dart';
import 'providers/cart_provider.dart';
import 'providers/order_provider.dart';
import 'providers/notification_provider.dart';
import 'services/local_storage_service.dart';

// Global navigator key for handling deep links
final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  
  // Load environment variables
  await dotenv.load(fileName: ".env");
  
  // Initialize local storage
  await LocalStorageService.init();
  
  runApp(
    MultiProvider(
      providers: [
        // Auth Provider
        ChangeNotifierProvider(
          create: (_) => AuthProvider(),
        ),
        // Product Provider
        ChangeNotifierProvider(
          create: (_) => ProductProvider(),
        ),
        // Cart Provider
        ChangeNotifierProvider(
          create: (_) => CartProvider(),
        ),
        // Order Provider
        ChangeNotifierProvider(
          create: (_) => OrderProvider(),
        ),
        // Notification Provider
        ChangeNotifierProvider(
          create: (_) => NotificationProvider(),
        ),
      ],
      child: const MyApp(),
    ),
  );
}
