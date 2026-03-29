/// lib/providers/notification_provider.dart - Notification State Management
library;

import 'package:flutter/material.dart';
import '../models/notification/notification_model.dart';

class NotificationProvider extends ChangeNotifier {
  /// List of all notifications
  List<NotificationModel> _notifications = [];
  
  /// Notification queue for batch processing
  final List<NotificationModel> _notificationQueue = [];
  
  /// Track notification analytics
  final Map<String, int> _notificationCount = {};
  
  /// Maximum notifications to keep (older ones are deleted)
  static const int maxNotifications = 50;
  
  /// Notification expiry time (in days)
  static const int expiryDays = 7;

  /// Getters
  List<NotificationModel> get notifications => _notifications;

  /// Get unread notifications count
  int get unreadCount => _notifications.where((n) => !n.isRead).length;

  /// Get only unread notifications
  List<NotificationModel> get unreadNotifications =>
      _notifications.where((n) => !n.isRead).toList();

  /// Get only read notifications
  List<NotificationModel> get readNotifications =>
      _notifications.where((n) => n.isRead).toList();

  /// Get notifications sorted by date (newest first)
  List<NotificationModel> getNotificationsSorted() {
    final sorted = List<NotificationModel>.from(_notifications);
    sorted.sort((a, b) => b.createdAt.compareTo(a.createdAt));
    return sorted;
  }

  /// Add new notification with auto-cleanup and persistence
  void addNotification(NotificationModel notification) {
    _notifications.insert(0, notification);
    
    // Track notification type count for analytics
    final typeKey = notification.type.toString();
    _notificationCount[typeKey] = (_notificationCount[typeKey] ?? 0) + 1;
    
    // Auto-cleanup old notifications if limit exceeded
    _cleanupOldNotifications();
    
    // Auto-delete expired notifications
    _deleteExpiredNotifications();
    
    notifyListeners();
  }
  
  /// Clean up notifications if limit is exceeded (keep most recent)
  void _cleanupOldNotifications() {
    if (_notifications.length > maxNotifications) {
      _notifications = _notifications.take(maxNotifications).toList();
    }
  }
  
  /// Delete notifications older than expiry time
  void _deleteExpiredNotifications() {
    final expiryDate = DateTime.now().subtract(Duration(days: expiryDays));
    _notifications.removeWhere((notif) => notif.createdAt.isBefore(expiryDate));
  }
  
  /// Get notification analytics - count by type
  Map<String, int> getNotificationAnalytics() {
    return Map.from(_notificationCount);
  }

  /// Create and add order confirmation notification
  void addOrderConfirmedNotification({
    required String orderId,
    required String orderCode,
    required String customerName,
    required List<NotificationItem> items,
    required double total,
  }) {
    try {
      final itemCount = items.fold<int>(0, (sum, item) => sum + item.quantity);
      final notification = NotificationModel(
        id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
        title: '✅ Order Confirmed!',
        message: 'Order #$orderCode with $itemCount item${itemCount > 1 ? 's' : ''} confirmed. We\'re preparing it now.',
        type: NotificationType.orderConfirmed,
        orderId: orderId,
        orderCode: orderCode,
        imageUrl: items.isNotEmpty ? items[0].productImage : null,
        isRead: false,
        createdAt: DateTime.now(),
        orderTotal: total,
        items: items,
        icon: '✅',
      );
      print('🔔 [NOTIFICATION] Order confirmed: #$orderCode | Customer: $customerName | Total: \$${total.toStringAsFixed(2)} | Items: $itemCount');
      addNotification(notification);
    } catch (e) {
      print('❌ [NOTIFICATION ERROR] Failed to create order confirmation: $e');
    }
  }

  /// Create and add payment successful notification
  void addPaymentSuccessfulNotification({
    required String orderId,
    required String orderCode,
    required double amount,
  }) {
    try {
      final notification = NotificationModel(
        id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
        title: '💳 Payment Successful',
        message: 'Payment of \$${amount.toStringAsFixed(2)} received for order #$orderCode.',
        type: NotificationType.paymentSuccessful,
        orderId: orderId,
        orderCode: orderCode,
        isRead: false,
        createdAt: DateTime.now(),
        orderTotal: amount,
        icon: '💳',
      );
      print('🔔 [NOTIFICATION] Payment received: #$orderCode | Amount: \$${amount.toStringAsFixed(2)}');
      addNotification(notification);
    } catch (e) {
      print('❌ [NOTIFICATION ERROR] Failed to create payment notification: $e');
    }
    );
    addNotification(notification);
  }

  /// Create and add order ready notification
  void addOrderReadyNotification({
    required String orderId,
    required String orderCode,
  }) {
    final notification = NotificationModel(
      id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
      title: '🎉 Order Ready!',
      message: 'Your order #$orderCode is ready! Driver will pick it up soon.',
      type: NotificationType.orderReady,
      orderId: orderId,
      orderCode: orderCode,
      isRead: false,
      createdAt: DateTime.now(),
      icon: '🎉',
    );
    addNotification(notification);
  }

  /// Create and add driver assigned notification
  void addDriverAssignedNotification({
    required String orderId,
    required String orderCode,
    required String driverName,
    required String driverPhone,
    String? driverImage,
  }) {
    final notification = NotificationModel(
      id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
      title: '🚗 Driver Assigned',
      message: 'Your delivery driver is $driverName. Contact: $driverPhone',
      type: NotificationType.driverAssigned,
      orderId: orderId,
      orderCode: orderCode,
      driverName: driverName,
      driverPhone: driverPhone,
      driverImage: driverImage,
      isRead: false,
      createdAt: DateTime.now(),
      icon: '🚗',
    );
    addNotification(notification);
  }

  /// Create and add driver nearby notification
  void addDriverNearbyNotification({
    required String orderId,
    required String orderCode,
    required String driverName,
  }) {
    final notification = NotificationModel(
      id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
      title: '📍 Driver Nearby!',
      message: '$driverName is arriving soon with your order #$orderCode!',
      type: NotificationType.driverNearby,
      orderId: orderId,
      orderCode: orderCode,
      driverName: driverName,
      isRead: false,
      createdAt: DateTime.now(),
      icon: '📍',
    );
    addNotification(notification);
  }

  /// Create and add order delivered notification
  void addOrderDeliveredNotification({
    required String orderId,
    required String orderCode,
  }) {
    final notification = NotificationModel(
      id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
      title: '📦 Order Delivered!',
      message: 'Your order #$orderCode has been delivered. Thank you for ordering!',
      type: NotificationType.orderDelivered,
      orderId: orderId,
      orderCode: orderCode,
      isRead: false,
      createdAt: DateTime.now(),
      icon: '📦',
    );
    addNotification(notification);
  }

  /// Create and add order cancelled notification
  void addOrderCancelledNotification({
    required String orderId,
    required String orderCode,
    required String reason,
  }) {
    final notification = NotificationModel(
      id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
      title: '❌ Order Cancelled',
      message: 'Your order #$orderCode has been cancelled. Reason: $reason',
      type: NotificationType.orderCancelled,
      orderId: orderId,
      orderCode: orderCode,
      isRead: false,
      createdAt: DateTime.now(),
      icon: '❌',
    );
    addNotification(notification);
  }

  /// Create and add promo offer notification
  void addPromoOfferNotification({
    required String title,
    required String message,
    String? imageUrl,
    String? actionUrl,
  }) {
    final notification = NotificationModel(
      id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
      title: '🎁 $title',
      message: message,
      type: NotificationType.promoOffer,
      imageUrl: imageUrl,
      actionUrl: actionUrl,
      isRead: false,
      createdAt: DateTime.now(),
      icon: '🎁',
    );
    addNotification(notification);
  }

  /// Create and add announcement notification
  void addAnnouncementNotification({
    required String title,
    required String message,
    String? imageUrl,
  }) {
    final notification = NotificationModel(
      id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
      title: '📢 $title',
      message: message,
      type: NotificationType.announcement,
      imageUrl: imageUrl,
      isRead: false,
      createdAt: DateTime.now(),
      icon: '📢',
    );
    addNotification(notification);
  }

  /// Create and add reminder notification
  void addReminderNotification({
    required String title,
    required String message,
  }) {
    final notification = NotificationModel(
      id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
      title: '⏰ $title',
      message: message,
      type: NotificationType.reminder,
      isRead: false,
      createdAt: DateTime.now(),
      icon: '⏰',
    );
    addNotification(notification);
  }

  /// Create and add loyalty rewards notification
  void addLoyaltyNotification({
    required String title,
    required String message,
    required double pointsEarned,
  }) {
    final notification = NotificationModel(
      id: 'notif_${DateTime.now().millisecondsSinceEpoch}',
      title: '⭐ $title',
      message: '$message You earned $pointsEarned loyalty points!',
      type: NotificationType.loyalty,
      isRead: false,
      createdAt: DateTime.now(),
      icon: '⭐',
    );
    addNotification(notification);
  }

  /// Mark notification as read
  void markAsRead(String notificationId) {
    final index = _notifications.indexWhere((n) => n.id == notificationId);
    if (index != -1) {
      _notifications[index] = _notifications[index].copyWith(isRead: true);
      notifyListeners();
    }
  }

  /// Mark all notifications as read
  void markAllAsRead() {
    for (int i = 0; i < _notifications.length; i++) {
      _notifications[i] = _notifications[i].copyWith(isRead: true);
    }
    notifyListeners();
  }

  /// Delete notification
  void deleteNotification(String notificationId) {
    _notifications.removeWhere((n) => n.id == notificationId);
    notifyListeners();
  }

  /// Delete all notifications
  void deleteAllNotifications() {
    _notifications.clear();
    notifyListeners();
  }

  /// Delete old notifications (older than specified days)
  void deleteOldNotifications({int olderThanDays = 30}) {
    final cutoffDate = DateTime.now().subtract(Duration(days: olderThanDays));
    _notifications.removeWhere((n) => n.createdAt.isBefore(cutoffDate));
    notifyListeners();
  }

  /// Get notifications by type
  List<NotificationModel> getNotificationsByType(NotificationType type) {
    return _notifications.where((n) => n.type == type).toList();
  }

  /// Get notifications by order ID
  List<NotificationModel> getNotificationsByOrderId(String orderId) {
    return _notifications.where((n) => n.orderId == orderId).toList();
  }

  /// Search notifications
  List<NotificationModel> searchNotifications(String query) {
    return _notifications
        .where((n) =>
            n.title.toLowerCase().contains(query.toLowerCase()) ||
            n.message.toLowerCase().contains(query.toLowerCase()))
        .toList();
  }

  /// Get recent notifications (last N hours)
  List<NotificationModel> getRecentNotifications({int withinHours = 24}) {
    final cutoffTime = DateTime.now().subtract(Duration(hours: withinHours));
    return _notifications.where((n) => n.createdAt.isAfter(cutoffTime)).toList();
  }

  /// Get high-priority notifications (order events, payments)
  List<NotificationModel> getHighPriorityNotifications() {
    final priorityTypes = [
      NotificationType.orderReady,
      NotificationType.paymentSuccessful,
      NotificationType.orderDelivered,
      NotificationType.orderCancelled,
      NotificationType.driverNearby,
      NotificationType.driverAssigned,
    ];
    return _notifications.where((n) => priorityTypes.contains(n.type)).toList();
  }

  /// Get notifications for a specific order with full history
  List<NotificationModel> getOrderNotificationHistory(String orderId) {
    return _notifications
        .where((n) => n.orderId == orderId)
        .toList()..sort((a, b) => a.createdAt.compareTo(b.createdAt)); // Chronological order
  }

  /// Mark all notifications of a specific type as read
  void markNotificationTypeAsRead(NotificationType type) {
    final indices = <int>[];
    for (int i = 0; i < _notifications.length; i++) {
      if (_notifications[i].type == type && !_notifications[i].isRead) {
        indices.add(i);
      }
    }
    for (int i in indices) {
      _notifications[i] = _notifications[i].copyWith(isRead: true);
    }
    if (indices.isNotEmpty) notifyListeners();
  }

  /// Get notification statistics
  Map<String, dynamic> getNotificationStats() {
    return {
      'total': _notifications.length,
      'unread': unreadCount,
      'read': readNotifications.length,
      'byType': _notificationCount,
      'oldestNotification': _notifications.isNotEmpty ? _notifications.last.createdAt : null,
      'newestNotification': _notifications.isNotEmpty ? _notifications.first.createdAt : null,
    };
  }

  /// Clear all
  void clearAll() {
    _notifications.clear();
    notifyListeners();
  }

  /// Simulate receiving a notification (for demo purposes)
  void simulateNotifications() {
    // Order Confirmed
    addOrderConfirmedNotification(
      orderId: 'order_123',
      orderCode: 'ORD-2025-001',
      customerName: 'John Doe',
      items: [
        NotificationItem(
          productId: 'prod_1',
          productName: 'Burger Combo',
          productImage: null,
          quantity: 2,
          price: 15.99,
        ),
        NotificationItem(
          productId: 'prod_2',
          productName: 'Iced Tea',
          quantity: 2,
          price: 2.99,
        ),
      ],
      total: 37.96,
    );

    // Payment Successful
    Future.delayed(const Duration(seconds: 2), () {
      addPaymentSuccessfulNotification(
        orderId: 'order_123',
        orderCode: 'ORD-2025-001',
        amount: 37.96,
      );
    });

    // Order Ready
    Future.delayed(const Duration(seconds: 4), () {
      addOrderReadyNotification(
        orderId: 'order_123',
        orderCode: 'ORD-2025-001',
      );
    });

    // Driver Assigned
    Future.delayed(const Duration(seconds: 6), () {
      addDriverAssignedNotification(
        orderId: 'order_123',
        orderCode: 'ORD-2025-001',
        driverName: 'Ahmed Hassan',
        driverPhone: '+1-555-0147',
      );
    });

    // Driver Nearby
    Future.delayed(const Duration(seconds: 8), () {
      addDriverNearbyNotification(
        orderId: 'order_123',
        orderCode: 'ORD-2025-001',
        driverName: 'Ahmed Hassan',
      );
    });

    // Promo Offer
    addPromoOfferNotification(
      title: '50% Off Lunch Special',
      message: 'Get 50% off on all burgers and sandwiches! Valid until 3 PM today.',
    );

    // Loyalty Reward
    addLoyaltyNotification(
      title: 'Loyalty Bonus',
      message: 'You completed 5 orders this month!',
      pointsEarned: 50,
    );
  }
}
