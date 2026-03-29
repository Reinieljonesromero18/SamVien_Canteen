# Architecture & Design Patterns

## 📐 Overall Architecture

The app follows **MVVM (Model-View-ViewModel)** architecture with **Provider** state management:

```
┌──────────────────────────────────────────────┐
│  PRESENTATION LAYER (UI)                     │
│  ┌────────────────────────────────────────┐  │
│  │  Screens & Widgets (Flutter UI)        │  │
│  │  - hot reload, responsive layout       │  │
│  └────┬──────────────────────────────────┘  │
└───────┼─────────────────────────────────────┘
        │ Consumer<Provider>
        │
┌───────▼─────────────────────────────────────┐
│  STATE MANAGEMENT LAYER (ViewModel)          │
│  ┌────────────────────────────────────────┐  │
│  │  ChangeNotifier Providers              │  │
│  │  - Hold app state                      │  │
│  │  - Handle business logic               │  │
│  │  - Notify UI of changes                │  │
│  └────┬──────────────────────────────────┘  │
└───────┼─────────────────────────────────────┘
        │ Call methods, use services
        │
┌───────▼─────────────────────────────────────┐
│  DATA LAYER                                  │
│  ┌────────────────────────────────────────┐  │
│  │  Services (Business Logic)             │  │
│  │  - ApiService (HTTP)                   │  │
│  │  - AuthService (Login/Register)        │  │
│  │  - ProductService (Products API)       │  │
│  │  - OrderService (Orders API)           │  │
│  │  - LocalStorageService (Cache)         │  │
│  └────┬──────────────────────────────────┘  │
└───────┼─────────────────────────────────────┘
        │ REST API calls
        │
        ▼
   Backend (PHP/MySQL)
```

---

## 🏗️ Layer Descriptions

### 1. Presentation Layer (Screens & Widgets)

**Responsibility:** Display UI and capture user interactions

**Files:**
- `screens/splash/splash_screen.dart` - App launch animation
- `screens/auth/login_screen.dart` - Login form
- `screens/auth/signup_screen.dart` - Registration form
- `screens/customer/home_screen.dart` - Main dashboard
- `screens/customer/cart_screen.dart` - Shopping cart
- `screens/customer/checkout_screen.dart` - Order placement
- `screens/customer/order_history_screen.dart` - Order list
- `screens/customer/order_tracking_screen.dart` - Order status
- `screens/customer/profile_screen.dart` - User profile

**Widgets:**
- `widgets/product_card.dart` - Product grid item
- `widgets/category_chip.dart` - Filter chip
- `widgets/cart_item_tile.dart` - Cart item
- `widgets/custom_bottom_nav.dart` - Navigation bar

**Characteristics:**
- 📱 Pure UI, no business logic
- 🎨 Uses Material Design 3
- 🔄 Reactive via Consumer widgets
- ♿ Accessible (semantic labels, proper text sizes)

---

### 2. State Management Layer (Providers)

**Responsibility:** Manage app state and coordinate between UI and services

**Files:**
- `providers/auth_provider.dart` - Authentication state
- `providers/product_provider.dart` - Products & search
- `providers/cart_provider.dart` - Shopping cart
- `providers/order_provider.dart` - Orders & tracking

**Key Components:**

#### AuthProvider
```dart
class AuthProvider extends ChangeNotifier {
  // State
  UserModel? user;
  String? token;
  bool isAuthenticated = false;
  bool isLoading = false;
  String? errorMessage;
  
  // Methods
  login(email, password)
  register(name, email, phone, password)
  logout()
  updateUser(user)
}
```

#### ProductProvider
```dart
class ProductProvider extends ChangeNotifier {
  // State
  List<ProductModel> allProducts = [];
  List<ProductModel> displayedProducts = [];
  List<CategoryModel> categories = [];
  
  // Methods
  loadInitialData()
  filterByCategory(categoryId)
  searchProducts(query)
  refreshProducts()
}
```

#### CartProvider
```dart
class CartProvider extends ChangeNotifier {
  // State
  Map<String, CartItemModel> items = {};
  
  // Methods
  addToCart(product)
  removeFromCart(productId)
  updateQuantity(productId, quantity)
  incrementQuantity(productId)
  decrementQuantity(productId)
  
  // Getters
  get totalQuantity
  get subtotal
  get deliveryFee
  get total
  get isEmpty
  get canPlaceOrder
}
```

#### OrderProvider
```dart
class OrderProvider extends ChangeNotifier {
  // State
  List<OrderModel> orders = [];
  OrderModel? currentOrder;
  
  // Methods
  createOrder(items, address)
  loadCustomerOrders(customerId)
  trackOrder(orderId)
  cancelOrder(orderId)
  getOrdersByStatus(status)
}
```

**Characteristics:**
- 🔄 Extends ChangeNotifier for reactivity
- 🎯 Single responsibility per provider
- 💾 Communicates with services
- 📢 Notifies UI of state changes

---

### 3. Data Layer (Services)

**Responsibility:** Handle API calls, authentication, and local storage

#### ApiService
```dart
class ApiService {
  // Singleton pattern
  static final ApiService _instance = ApiService._internal();
  
  late Dio _dio;
  
  // Responsibilities
  - HTTP requests (GET, POST, PUT, DELETE)
  - Request/response interceptors
  - Error handling & retry logic
  - Token injection in headers
  - Error message conversion
}
```

#### AuthService
```dart
class AuthService {
  // Responsibilities
  - User login
  - User registration
  - Logout
  - Token refresh
  - Uses ApiService for HTTP
  - Uses LocalStorageService for persistence
}
```

#### ProductService
```dart
class ProductService {
  // Responsibilities
  - Fetch all products
  - Fetch by category
  - Search products
  - Fetch categories
}
```

#### OrderService
```dart
class OrderService {
  // Responsibilities
  - Create new order
  - Fetch customer orders
  - Track order status
  - Cancel order
}
```

#### LocalStorageService
```dart
class LocalStorageService {
  // Responsibilities
  - Save/get/clear tokens
  - Save/get/clear user data
  - Save/get cart items
  - Generic key-value storage
  - Uses SharedPreferences
}
```

**Characteristics:**
- 🌐 Communicates with backend
- 💾 Manages persistence
- ⚠️ Handles errors gracefully
- 🔒 Manages authentication tokens

---

## 🔄 Data Flow Example: Adding Item to Cart

```
User taps "Add to Cart" button on ProductCard
            ↓
       onPressed callback
            ↓
   cartProvider.addToCart(product)
            ↓
        CartProvider method
   ├─ Add to items map
   ├─ Calculate prices
   ├─ notifyListeners()  ← Rebuilds UI
   └─ localStorage.saveCart()  ← Persist data
            ↓
   LocalStorageService
   └─ shared_preferences.setString('cart', json)
            ↓
    UI rebuilds via Consumer
    ├─ Shows updated cart count
    ├─ Shows item in cart
    └─ Shows total price
```

---

## 🔐 Authentication Flow

### Login Flow
```
User enters credentials
          ↓
LoginScreen.onPressed()
          ↓
authProvider.login(email, password)
          ↓
AuthProvider.login()
          ↓
authService.login(email, password)
          ↓
ApiService.post('/api/auth/login')
          ↓
Backend validates, returns {token, user}
          ↓
AuthProvider updates:
  - token = token
  - user = user
  - isAuthenticated = true
          ↓
localStorage.saveToken(token)
localStorage.saveUser(user)
          ↓
notifyListeners()
          ↓
App.dart Consumer<AuthProvider>
  - Detects isAuthenticated = true
  - Navigates to HomeScreen
          ↓
HomeScreen loads, shows user name
```

### Token Injection
```
Every API request includes Authorization header:

ApiService.get('/api/products/list')
          ↓
Before request: InterceptorUtil
  - Get token from SharedPreferences
  - Add header: Authorization: Bearer {token}
          ↓
Dio sends request with token
          ↓
Backend validates token
  - If valid: Returns data (200)
  - If invalid: Returns error (401)
          ↓
If 401: ApiService.handleError()
  - Clears token & user
  - Triggers logout in AuthProvider
  - User redirected to login
```

---

## 🛒 Shopping Cart State Management

### Cart Item Model
```dart
class CartItemModel {
  final String id;
  final ProductModel product;
  int quantity;
  final DateTime addedAt;
  
  // Calculated properties
  double get price => product.price * quantity;
}
```

### Cart Operations

**Add to Cart:**
```dart
addToCart(ProductModel product) {
  if (items.containsKey(product.id)) {
    items[product.id]!.quantity++;  // Increment if exists
  } else {
    items[product.id] = CartItemModel(
      id: product.id,
      product: product,
      quantity: 1,
      addedAt: DateTime.now(),
    );
  }
  notifyListeners();
  localStorage.saveCart(items);
}
```

**Remove from Cart:**
```dart
removeFromCart(String productId) {
  items.remove(productId);
  notifyListeners();
  localStorage.saveCart(items);
}
```

**Update Quantity:**
```dart
updateQuantity(String productId, int quantity) {
  if (items.containsKey(productId)) {
    if (quantity <= 0) {
      items.remove(productId);
    } else {
      items[productId]!.quantity = quantity;
    }
    notifyListeners();
    localStorage.saveCart(items);
  }
}
```

### Price Calculation
```dart
get subtotal {
  return items.values.fold<double>(
    0,
    (sum, item) => sum + item.price,
  );
}

get deliveryFee => 50.0;  // From constants

get total => subtotal + deliveryFee;
```

---

## 📦 Order Creation Flow

```
User clicks Checkout
          ↓
CheckoutScreen
  ├─ Validates address (min 10 chars)
  ├─ Shows order summary
  └─ User clicks "Place Order"
          ↓
orderProvider.createOrder(
  items: cartProvider.items,
  address: deliveryAddress,
  ...
)
          ↓
OrderProvider.createOrder()
  ├─ Calculate total
  └─ Call orderService.createOrder()
          ↓
OrderService.createOrder()
  └─ ApiService.post('/api/orders/create', {
      customer_id,
      items[],
      subtotal,
      delivery_fee,
      total,
      delivery_address
    })
          ↓
Backend creates order in database
Returns: {order_id, order_code, ...}
          ↓
OrderProvider updates:
  ├─ currentOrder = response
  ├─ orders.add(response)
  └─ notifyListeners()
          ↓
CheckoutScreen receives update
  ├─ Shows success dialog with order #
  ├─ Clears cart: cartProvider.clear()
  └─ Navigates back to home
```

---

## 🔍 Error Handling Strategy

### API Error Handling

```
Dio request fails (network, timeout, server error)
          ↓
Dio onError interceptor catches exception
          ↓
handleError(DioException e) → String message
  ├─ DioExceptionType.connectionTimeout 
  │  → "Connection timeout. Check internet"
  ├─ DioExceptionType.sendTimeout
  │  → "Request timeout. Try again"
  ├─ DioExceptionType.receiveTimeout
  │  → "Response timeout. Try again"
  ├─ DioExceptionType.badResponse
  │  → Parse backend error message
  └─ DioExceptionType.unknown
     → "Unknown error. Try again"
          ↓
Provider catches error in try-catch
          ↓
Provider.errorMessage = message
Provider.notifyListeners()
          ↓
UI Consumer checks:
  if (provider.errorMessage != null)
    ScaffoldMessenger.showSnackBar(message)
          ↓
User sees friendly error message
```

### Retry Logic
```
Future<void> login(String email, String password) async {
  isLoading = true;
  errorMessage = null;
  notifyListeners();
  
  try {
    final response = await authService.login(email, password);
    token = response.token;
    user = response.user;
    isAuthenticated = true;
  } catch (e) {
    errorMessage = e.toString();
  } finally {
    isLoading = false;
    notifyListeners();
  }
}
```

---

## 🎨 UI Rendering Pattern

### Consumer Pattern (Reactive UI)
```dart
Consumer<AuthProvider>(
  builder: (context, authProvider, child) {
    // Rebuilds ONLY when AuthProvider changes
    // authProvider.user, authProvider.isLoading, etc.
    return Column(
      children: [
        Text('Hello, ${authProvider.user?.name}'),
        if (authProvider.isLoading)
          CircularProgressIndicator()
        else
          LoginButton(),
      ],
    );
  },
)
```

### Multiple Provider Consumer
```dart
Consumer2<CartProvider, OrderProvider>(
  builder: (context, cartProvider, orderProvider, _) {
    return Column(
      children: [
        Text('Items: ${cartProvider.totalQuantity}'),
        Text('Total: ${cartProvider.total}'),
      ],
    );
  },
)
```

---

## 🔌 API Integration Pattern

### Request Example
```dart
// ProductService.getProducts()
Future<List<ProductModel>> getProducts([String? categoryId]) async {
  try {
    final response = await apiService.dio.get(
      '${AppConfig.API_PRODUCTS}?'  // /api/products/list?
      '${categoryId != null ? 'category_id=$categoryId' : ''}',
    );
    
    return List<ProductModel>.from(
      (response.data as List).map(
        (item) => ProductModel.fromJson(item as Map<String, dynamic>),
      ),
    );
  } on DioException catch (e) {
    throw 'Failed to load products: ${e.message}';
  }
}
```

### Response Example
```json
[
  {
    "product_id": "prod_123",
    "product_code": "PROD001",
    "product_name": "Margherita Pizza",
    "product_price": "350.00",
    "product_image": "http://server/images/pizza.jpg",
    ...
  }
]
```

### JSON Serialization
```dart
class ProductModel {
  final String id;
  final String name;
  final double price;
  
  factory ProductModel.fromJson(Map<String, dynamic> json) {
    return ProductModel(
      id: json['product_id'],
      name: json['product_name'],
      price: double.parse(json['product_price'] ?? '0'),
    );
  }
  
  Map<String, dynamic> toJson() => {
    'product_id': id,
    'product_name': name,
    'product_price': price.toString(),
  };
}
```

---

## 💾 Local Storage Pattern

### Persistence Flow
```
App State (Providers)
          ↓
Data Changed
          ↓
Service Method Called
  ├─ localStorage.saveToken(token)
  ├─ localStorage.saveUser(user)
  ├─ localStorage.saveCart(items)
          ↓
SharedPreferences API
  ├─ setString('token', json)
  ├─ setString('user', json)
  ├─ setString('cart', json)
          ↓
Data persisted to device storage
```

### Recovery Flow
```
App Starts
          ↓
main.dart - LocalStorageService.init()
  └─ Opens SharedPreferences
          ↓
main.dart - MultiProvider setup
  └─ AuthProvider calls _loadUserFromStorage()
          ↓
localStorage.getToken()
localStorage.getUser()
          ↓
If token exists:
  ├─ Set isAuthenticated = true
  ├─ Go to HomeScreen
  └─ Refresh user data from API
Else:
  └─ Show LoginScreen
```

---

## 🎯 Design Pattern Summary

| Pattern | Usage |
|---------|-------|
| **MVVM** | Overall architecture |
| **Provider** | State management |
| **Repository** | Services layer |
| **Singleton** | ApiService (one Dio instance) |
| **Consumer** | UI reactivity |
| **Try-Catch** | Error handling |
| **Factory Methods** | JSON deserializ |
| **ChangeNotifier** | State reactivity |
| **Observer** | Providers notify UI |

---

## 📊 Dependency Injection

### Provider Setup (main.dart)
```dart
MultiProvider(
  providers: [
    ChangeNotifierProvider<AuthProvider>(
      create: (_) => AuthProvider(),
    ),
    ChangeNotifierProvider<ProductProvider>(
      create: (_) => ProductProvider(),
    ),
    ChangeNotifierProvider<CartProvider>(
      create: (_) => CartProvider(),
    ),
    ChangeNotifierProvider<OrderProvider>(
      create: (_) => OrderProvider(),
    ),
  ],
  child: MyApp(),
)
```

### Service Injection (Providers)
```dart
class AuthProvider extends ChangeNotifier {
  late AuthService authService;
  
  AuthProvider() {
    authService = AuthService();  // Manual DI
  }
}
```

---

## 🔄 Reactive Programming

### Stream Pattern (Optional Enhancement)
```dart
// Current: ChangeNotifier polling
orderProvider.trackOrder(orderId)  // Manual refresh

// Alternative: Stream for real-time updates
Stream<OrderModel> trackOrderStream(String orderId) {
  return Stream.periodic(Duration(seconds: 5)).asyncMap(
    (_) => orderService.trackOrder(orderId)
  );
}
```

---

## ✅ Best Practices Implemented

✅ **Separation of Concerns** - Each layer has specific responsibility
✅ **Single Responsibility** - Each provider/service does one thing
✅ **DRY (Don't Repeat Yourself)** - Reusable widgets & methods
✅ **KISS (Keep It Simple)** - Easy to understand code
✅ **Error Handling** - Graceful error management
✅ **State Management** - Clear, predictable state updates
✅ **Caching** - Local storage for offline support
✅ **Security** - Tokens, secure storage ready
✅ **Scalability** - Easy to add new features
✅ **Testability** - Isolated services for mocking

---

## 🚀 Future Enhancements

1. **Real-time Updates** - WebSocket for instant order tracking
2. **Push Notifications** - Firebase Cloud Messaging
3. **Caching** - Smart API response caching
4. **Offline Mode** - Complete offline functionality
5. **Payment Integration** - In-app payment gateway
6. **Reviews & Ratings** - Customer feedback system
7. **Favorite Items** - Save favorite dishes
8. **Promo Codes** - Discount code system
9. **Analytics** - Track user behavior
10. **Dark Mode** - Theme switching

---

**Architecture implementation complete! All patterns follow Flutter best practices. 🎉**
