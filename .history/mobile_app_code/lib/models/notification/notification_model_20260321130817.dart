/// lib/models/notification/notification_model.dart - Notification Data Model
library;

/// Notification Types in the app
enum NotificationType {
  orderConfirmed,      // Order placed and confirmed
  paymentSuccessful,   // Payment processing successful
  orderReady,          // Order ready for pickup/delivery
  driverAssigned,      // Driver assigned to order
  driverNearby,        // Driver is nearby
  orderDelivered,      // Order delivered successfully
  orderCancelled,      // Order cancelled
  promoOffer,          // Promotional offers
  announcement,        // General announcements
  reminder,            // Reminder notifications
  loyalty,             // Loyalty rewards
  other,               // Other notifications
}

/// Notification Model
class NotificationModel {
  final String id;
  final String title;
  final String message;
  final NotificationType type;
  final String? orderId;
  final String? orderCode;
  final String? imageUrl;
  final String? icon;
  final bool isRead;
  final DateTime createdAt;
  
  // Additional data based on notification type
  final double? orderTotal;
  final List<NotificationItem>? items;
  final String? driverName;
  final String? driverPhone;
  final String? driverImage;
  final String? actionUrl;

  NotificationModel({
    required this.id,
    required this.title,
    required this.message,
    required this.type,
    this.orderId,
    this.orderCode,
    this.imageUrl,
    this.icon,
    this.isRead = false,
    required this.createdAt,
    this.orderTotal,
    this.items,
    this.driverName,
    this.driverPhone,
    this.driverImage,
    this.actionUrl,
  });

  /// Mark notification as read
  NotificationModel copyWith({
    bool? isRead,
  }) {
    return NotificationModel(
      id: id,
      title: title,
      message: message,
      type: type,
      orderId: orderId,
      orderCode: orderCode,
      imageUrl: imageUrl,
      icon: icon,
      isRead: isRead ?? this.isRead,
      createdAt: createdAt,
      orderTotal: orderTotal,
      items: items,
      driverName: driverName,
      driverPhone: driverPhone,
      driverImage: driverImage,
      actionUrl: actionUrl,
    );
  }

  factory NotificationModel.fromJson(Map<String, dynamic> json) {
    return NotificationModel(
      id: json['id']?.toString() ?? '',
      title: json['title']?.toString() ?? '',
      message: json['message']?.toString() ?? '',
      type: _parseNotificationType(json['type']?.toString() ?? 'other'),
      orderId: json['order_id']?.toString(),
      orderCode: json['order_code']?.toString(),
      imageUrl: json['image_url']?.toString(),
      icon: json['icon']?.toString(),
      isRead: json['is_read'] == 1 || json['is_read'] == true,
      createdAt: json['created_at'] != null
          ? DateTime.parse(json['created_at'].toString())
          : DateTime.now(),
      orderTotal: double.tryParse(json['order_total']?.toString() ?? '0'),
      items: (json['items'] as List?)
          ?.map((item) => NotificationItem.fromJson(item as Map<String, dynamic>))
          .toList(),
      driverName: json['driver_name']?.toString(),
      driverPhone: json['driver_phone']?.toString(),
      driverImage: json['driver_image']?.toString(),
      actionUrl: json['action_url']?.toString(),
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'title': title,
    'message': message,
    'type': type.toString().split('.').last,
    'order_id': orderId,
    'order_code': orderCode,
    'image_url': imageUrl,
    'icon': icon,
    'is_read': isRead ? 1 : 0,
    'created_at': createdAt.toIso8601String(),
    'order_total': orderTotal,
    'items': items?.map((item) => item.toJson()).toList(),
    'driver_name': driverName,
    'driver_phone': driverPhone,
    'driver_image': driverImage,
    'action_url': actionUrl,
  };

  static NotificationType _parseNotificationType(String type) {
    switch (type.toLowerCase()) {
      case 'orderconfirmed':
        return NotificationType.orderConfirmed;
      case 'paymentsuccessful':
        return NotificationType.paymentSuccessful;
      case 'orderready':
        return NotificationType.orderReady;
      case 'driverassigned':
        return NotificationType.driverAssigned;
      case 'drivernearby':
        return NotificationType.driverNearby;
      case 'orderdelivered':
        return NotificationType.orderDelivered;
      case 'ordercancelled':
        return NotificationType.orderCancelled;
      case 'promooffer':
      case 'promo':
        return NotificationType.promoOffer;
      case 'announcement':
        return NotificationType.announcement;
      case 'reminder':
        return NotificationType.reminder;
      case 'loyalty':
        return NotificationType.loyalty;
      default:
        return NotificationType.other;
    }
  }
}

/// Notification Item (for order items in notification)
class NotificationItem {
  final String productId;
  final String productName;
  final String? productImage;
  final int quantity;
  final double price;

  NotificationItem({
    required this.productId,
    required this.productName,
    this.productImage,
    required this.quantity,
    required this.price,
  });

  factory NotificationItem.fromJson(Map<String, dynamic> json) {
    return NotificationItem(
      productId: json['product_id']?.toString() ?? '',
      productName: json['product_name']?.toString() ?? '',
      productImage: json['product_image']?.toString(),
      quantity: int.tryParse(json['quantity']?.toString() ?? '0') ?? 0,
      price: double.tryParse(json['price']?.toString() ?? '0') ?? 0.0,
    );
  }

  Map<String, dynamic> toJson() => {
    'product_id': productId,
    'product_name': productName,
    'product_image': productImage,
    'quantity': quantity,
    'price': price,
  };
}
