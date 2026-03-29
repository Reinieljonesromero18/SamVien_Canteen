# Backend API Integration Guide

## 📡 REST API Endpoints Documentation

Your Flutter mobile app communicates with your existing PHP/XAMPP backend through REST APIs.

---

## 1. AUTHENTICATION ENDPOINTS

### Login
**Endpoint:**
```
POST /api/auth/login
```

**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "password123"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Login successful",
  "token": "abc123def456...",
  "user": {
    "id": "customer_id_123",
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "09123456789",
    "role": "customer",
    "created_at": "2024-01-15T10:30:00Z"
  }
}
```

**Error Response (400):**
```json
{
  "success": false,
  "message": "Invalid email or password"
}
```

---

### Register
**Endpoint:**
```
POST /api/auth/register
```

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "phoneno": "09123456789",
  "password": "password123"
}
```

**Success Response (201):**
```json
{
  "success": true,
  "message": "Registration successful",
  "customer_id": "new_customer_id"
}
```

---

## 2. PRODUCTS ENDPOINTS

### Get All Products
**Endpoint:**
```
GET /api/products/list
```

**Response (200):**
```json
[
  {
    "product_id": "prod_123",
    "product_code": "PROD001",
    "product_name": "Margherita Pizza",
    "product_desc": "Classic Margherita with fresh basil",
    "product_price": "350.00",
    "category_id": "cat_001",
    "category_name": "Pizza",
    "product_quantity": 10,
    "product_image": "http://your-server/images/pizza.jpg",
    "created_at": "2024-01-15T10:30:00Z"
  }
]
```

### Get Products by Category
**Endpoint:**
```
GET /api/products/list?category_id=cat_001
```

---

## 3. CATEGORIES ENDPOINT

### Get All Categories
**Endpoint:**
```
GET /api/categories/list
```

**Response (200):**
```json
[
  {
    "category_id": "cat_001",
    "category_name": "Pizza",
    "category_desc": "Delicious pizzas",
    "created_at": "2024-01-15T10:30:00Z"
  },
  {
    "category_id": "cat_002",
    "category_name": "Pasta",
    "category_desc": "Authentic Italian pasta",
    "created_at": "2024-01-15T10:30:00Z"
  }
]
```

---

## 4. ORDERS ENDPOINTS

### Create Order
**Endpoint:**
```
POST /api/orders/create
```

**Request Body:**
```json
{
  "customer_id": "customer_id_123",
  "customer_name": "John Doe",
  "items": [
    {
      "product_id": "prod_001",
      "product_name": "Margherita Pizza",
      "product_price": 350,
      "product_qty": 2
    },
    {
      "product_id": "prod_002",
      "product_name": "Coke",
      "product_price": 50,
      "product_qty": 1
    }
  ],
  "subtotal": 750,
  "delivery_fee": 50,
  "total": 800,
  "delivery_address": "123 Main St, City",
  "order_status": "Pending"
}
```

**Success Response (201):**
```json
{
  "success": true,
  "message": "Order created successfully",
  "order": {
    "order_id": "order_abc123",
    "order_code": "ORD-0001",
    "customer_id": "customer_id_123",
    "customer_name": "John Doe",
    "items": [...],
    "subtotal": 750,
    "delivery_fee": 50,
    "total": 800,
    "order_status": "Pending",
    "delivery_address": "123 Main St, City",
    "created_at": "2024-01-15T10:30:00Z"
  }
}
```

---

### Get Customer Orders
**Endpoint:**
```
GET /api/orders/list?customer_id=customer_id_123
```

**Response (200):**
```json
[
  {
    "order_id": "order_abc123",
    "order_code": "ORD-0001",
    "customer_id": "customer_id_123",
    "customer_name": "John Doe",
    "items": [...],
    "subtotal": 750,
    "delivery_fee": 50,
    "total": 800,
    "order_status": "Pending",
    "created_at": "2024-01-15T10:30:00Z"
  }
]
```

---

### Track Order
**Endpoint:**
```
GET /api/orders/track?order_id=order_abc123
```

**Response (200):**
```json
{
  "success": true,
  "order": {
    "order_id": "order_abc123",
    "order_code": "ORD-0001",
    "order_status": "Out for Delivery",
    "items": [
      {
        "id": "item_1",
        "prod_id": "prod_001",
        "prod_name": "Margherita Pizza",
        "prod_price": 350,
        "prod_qty": 2
      }
    ],
    "delivery_address": "123 Main St, City",
    "created_at": "2024-01-15T10:30:00Z"
  }
}
```

---

## 5. Error Handling

### Standard Error Response
```json
{
  "success": false,
  "message": "Error description here",
  "error_code": 400
}
```

### Common HTTP Status Codes
- `200` - OK (successful GET, POST, PUT)
- `201` - Created (successful POST creating resource)
- `400` - Bad Request (invalid input)
- `401` - Unauthorized (invalid token)
- `404` - Not Found (resource doesn't exist)
- `500` - Server Error (backend error)

---

## 6. Testing API Endpoints

### Using Postman

1. **Create Postman Collection**
   - New Collection → "SamVien API"

2. **Add Login Request**
   - Method: POST
   - URL: `http://192.168.1.5/SamVien_Canteen/api/auth/login`
   - Body (JSON):
   ```json
   {
     "email": "admin@mail.com",
     "password": "codeastro.com"
   }
   ```

3. **Copy token from response**

4. **Add Authorization Header**
   - Key: `Authorization`
   - Value: `Bearer {token}`

5. **Test other endpoints** with token

### Using cURL

```bash
# Login
curl -X POST http://192.168.1.5/SamVien_Canteen/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@mail.com","password":"codeastro.com"}'

# Get Products
curl -X GET http://192.168.1.5/SamVien_Canteen/api/products/list \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

---

## 7. Backend Requirements

Ensure your PHP backend includes:

✅ **CORS Support**
```php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
```

✅ **JSON Responses**
```php
header('Content-Type: application/json');
echo json_encode($response);
```

✅ **Input Validation**
```php
if (empty($_POST['email']) || empty($_POST['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
}
```

✅ **Error Handling**
```php
try {
    // ... database operations
    http_response_code(200);
    echo json_encode(['success' => true, ...]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
```

---

## 8. CORS Issues?

If you get CORS errors, add this to your PHP backend:

```php
<?php
// At the top of each API file
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 3600');

// Handle OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Rest of your API code...
?>
```

---

## 9. Token Management

The app automatically:
- ✅ Saves token from login response
- ✅ Includes token in all subsequent requests
- ✅ Refreshes token on 401 response
- ✅ Clears token on logout

**Token is stored in:** `SharedPreferences` (secure local storage)

---

## 10. Status Updates for Orders

Your admin panel should set order status to trigger app notifications:

```
Pending → Confirmed → Preparing → Ready → Out for Delivery → Delivered
```

Or:
```
Pending → Preparing → Ready → Out for Delivery → Delivered
```

Or:
```
Pending → Cancelled
```

---

**API Integration Complete! 🎉**

The Flutter app is ready to communicate with your backend using the documented endpoints above.
