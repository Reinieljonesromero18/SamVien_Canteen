/// lib/screens/customer/order_history_screen.dart - Customer Order History
library;

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../config/app_constants.dart';
import '../../providers/auth_provider.dart';
import '../../providers/order_provider.dart';
import 'order_tracking_screen.dart';
import 'receipt_screen.dart';
import '../../models/payment/receipt_model.dart';

class OrderHistoryScreen extends StatefulWidget {
  const OrderHistoryScreen({super.key});

  @override
  State<OrderHistoryScreen> createState() => _OrderHistoryScreenState();
}

class _OrderHistoryScreenState extends State<OrderHistoryScreen> {
  @override
  void initState() {
    super.initState();
    Future.microtask(() {
      final authProvider = context.read<AuthProvider>();
      if (authProvider.user != null) {
        context.read<OrderProvider>().loadCustomerOrders(
          authProvider.user!.id,
        );
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('My Orders'),
        elevation: 0,
        backgroundColor: Colors.transparent,
      ),
      body: Consumer<AuthProvider>(
        builder: (context, authProvider, _) {
          if (authProvider.user == null) {
            return const Center(child: Text('Please login to view orders'));
          }

          return Consumer<OrderProvider>(
            builder: (context, orderProvider, _) {
              if (orderProvider.isLoading) {
                return const Center(child: CircularProgressIndicator());
              }

              if (orderProvider.orders.isEmpty) {
                return Center(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: const [
                      Icon(
                        Icons.receipt_long_outlined,
                        size: 80,
                        color: AppColors.textHint,
                      ),
                      SizedBox(height: AppSpacing.md),
                      Text(
                        'No orders yet',
                        style: TextStyle(
                          fontSize: AppFontSizes.lg,
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ],
                  ),
                );
              }

              return RefreshIndicator(
                onRefresh: () => orderProvider.refreshOrders(authProvider.user!.id),
                child: ListView.builder(
                  padding: const EdgeInsets.all(AppSpacing.md),
                  itemCount: orderProvider.orders.length,
                  itemBuilder: (context, index) {
                    final order = orderProvider.orders[index];
                    return Card(
                      margin: const EdgeInsets.only(bottom: AppSpacing.md),
                      elevation: 2,
                      child: Padding(
                        padding: const EdgeInsets.all(AppSpacing.md),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            // Order Header
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  'Order #${order.code}',
                                  style: const TextStyle(
                                    fontSize: AppFontSizes.base,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: AppSpacing.sm,
                                    vertical: AppSpacing.xs,
                                  ),
                                  decoration: BoxDecoration(
                                    color: _getStatusColor(order.status).withOpacity(0.2),
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  child: Text(
                                    order.status,
                                    style: TextStyle(
                                      color: _getStatusColor(order.status),
                                      fontWeight: FontWeight.w600,
                                      fontSize: AppFontSizes.xs,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: AppSpacing.md),

                            // Order Details Grid
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Text(
                                      'Total Amount',
                                      style: TextStyle(
                                        fontSize: AppFontSizes.xs,
                                        color: AppColors.textSecondary,
                                      ),
                                    ),
                                    const SizedBox(height: AppSpacing.xs),
                                    Text(
                                      '₱${order.total.toStringAsFixed(2)}',
                                      style: const TextStyle(
                                        fontSize: AppFontSizes.lg,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.primary,
                                      ),
                                    ),
                                  ],
                                ),
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Text(
                                      'Items',
                                      style: TextStyle(
                                        fontSize: AppFontSizes.xs,
                                        color: AppColors.textSecondary,
                                      ),
                                    ),
                                    const SizedBox(height: AppSpacing.xs),
                                    Text(
                                      '${order.items.length} items',
                                      style: const TextStyle(
                                        fontSize: AppFontSizes.lg,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ],
                                ),
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    const Text(
                                      'Date',
                                      style: TextStyle(
                                        fontSize: AppFontSizes.xs,
                                        color: AppColors.textSecondary,
                                      ),
                                    ),
                                    const SizedBox(height: AppSpacing.xs),
                                    Text(
                                      _formatDate(order.createdAt),
                                      style: const TextStyle(
                                        fontSize: AppFontSizes.sm,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                            const SizedBox(height: AppSpacing.md),

                            // Action Buttons
                            Row(
                              children: [
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: () {
                                      Navigator.of(context).push(
                                        MaterialPageRoute(
                                          builder: (_) => OrderTrackingScreen(
                                            orderId: order.id,
                                          ),
                                        ),
                                      );
                                    },
                                    icon: const Icon(Icons.location_on_outlined, size: 18),
                                    label: const Text('Track'),
                                    style: OutlinedButton.styleFrom(
                                      padding: const EdgeInsets.symmetric(vertical: AppSpacing.sm),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: AppSpacing.sm),
                                Expanded(
                                  child: ElevatedButton.icon(
                                    onPressed: () {
                                      // Generate receipt
                                      _showReceipt(context, order, authProvider.user!.name);
                                    },
                                    icon: const Icon(Icons.receipt_outlined, size: 18),
                                    label: const Text('Receipt'),
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: AppColors.primary,
                                      padding: const EdgeInsets.symmetric(vertical: AppSpacing.sm),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
              );
            },
          );
        },
      ),
    );
  }

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'pending':
        return AppColors.warning;
      case 'confirmed':
      case 'preparing':
      case 'ready':
        return AppColors.primary;
      case 'out for delivery':
        return AppColors.accent;
      case 'delivered':
        return AppColors.success;
      case 'cancelled':
        return AppColors.error;
      default:
        return AppColors.textSecondary;
    }
  }

  String _formatDate(DateTime dateTime) {
    return '${dateTime.day}/${dateTime.month}/${dateTime.year} ${dateTime.hour}:${dateTime.minute.toString().padLeft(2, '0')}';
  }

  void _showReceipt(BuildContext context, dynamic order, String customerName) {
    final authProvider = context.read<AuthProvider>();
    // Generate receipt model
    final receipt = ReceiptModel(
      id: order.id,
      receiptNumber: 'RCP-${order.code}',
      orderCode: order.code,
      customerId: order.customerId,
      customerName: customerName,
      customerEmail: authProvider.user?.email ?? '',
      customerPhone: order.deliveryAddress ?? '',
      items: order.items,
      subtotal: order.subtotal,
      deliveryFee: order.deliveryFee,
      discountAmount: 0,
      taxAmount: 0,
      totalAmount: order.total,
      paymentMethod: 'Pending',
      status: order.status,
      issuedAt: order.createdAt,
    );

    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => ReceiptScreen(receipt: receipt),
      ),
    );
  }
}
