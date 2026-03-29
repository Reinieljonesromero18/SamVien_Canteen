/// lib/screens/customer/checkout_screen.dart - Order Placement & Confirmation
library;

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../config/app_constants.dart';
import '../../providers/cart_provider.dart';
import '../../providers/auth_provider.dart';
import '../../providers/order_provider.dart';
import '../../providers/product_provider.dart';
import '../../providers/notification_provider.dart';
import '../../models/notification/notification_model.dart';
import '../../services/order_service.dart' show OrderService, OrderItemData, OrderResponse;
import 'payment_screen.dart';

class CheckoutScreen extends StatefulWidget {
  const CheckoutScreen({super.key});

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  final _addressController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  bool _agreeToTerms = false;

  @override
  void initState() {
    super.initState();
    // Prefill address from user profile
    final authProvider = context.read<AuthProvider>();
    if (authProvider.user?.address != null && authProvider.user!.address!.isNotEmpty) {
      _addressController.text = authProvider.user!.address!;
    }
  }

  @override
  void dispose() {
    _addressController.dispose();
    super.dispose();
  }

  void _handlePlaceOrder() async {
    if (!_formKey.currentState!.validate()) return;
    
    if (!_agreeToTerms) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Please agree to the terms and conditions'),
          backgroundColor: AppColors.error,
        ),
      );
      return;
    }

    final authProvider = context.read<AuthProvider>();
    final cartProvider = context.read<CartProvider>();
    final orderProvider = context.read<OrderProvider>();

    if (authProvider.user == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('User not found. Please login again.')),
      );
      return;
    }

    // Prepare order items
    final orderItems = cartProvider.items.map((item) {
      return OrderItemData(
        productId: item.product.id,
        productName: item.product.name,
        productPrice: item.product.price,
        quantity: item.quantity,
      );
    }).toList();

    // Place order
    final success = await orderProvider.createOrder(
      customerId: authProvider.user!.id,
      customerName: authProvider.user!.name,
      items: orderItems,
      subtotal: cartProvider.subtotal,
      deliveryFee: cartProvider.deliveryFee,
      total: cartProvider.total,
      deliveryAddress: _addressController.text.trim(),
    );

    if (!mounted) return;

    if (success) {
      // Create order confirmation notification
      if (orderProvider.currentOrder != null) {
        final order = orderProvider.currentOrder!;
        final notificationProvider = context.read<NotificationProvider>();
        
        // Convert OrderItemModel to NotificationItem
        final notificationItems = order.items
            .map((item) => NotificationItem(
              productId: item.productId,
              productName: item.productName,
              productImage: null, // OrderItemModel doesn't have imageUrl
              quantity: item.quantity,
              price: item.productPrice,
            ))
            .toList();
        
        notificationProvider.addOrderConfirmedNotification(
          orderId: order.id,
          orderCode: order.code,
          customerName: authProvider.user!.name,
          items: notificationItems,
          total: order.total,
        );
      }
      
      // Don't clear cart yet - wait until payment is verified
      // Cart will be cleared when payment is confirmed

      // Show success dialog with payment option
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (_) => AlertDialog(
          title: const Text('Order Placed!'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.check_circle,
                color: AppColors.success,
                size: 80,
              ),
              const SizedBox(height: AppSpacing.md),
              Text(
                'Order #${orderProvider.currentOrder?.code ?? 'N/A'}',
                style: Theme.of(context).textTheme.titleLarge,
              ),
              const SizedBox(height: AppSpacing.sm),
              const Text(
                'Your order has been placed. Please proceed to payment.',
                textAlign: TextAlign.center,
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () {
                Navigator.pop(context); // Close dialog
                Navigator.popUntil(context, (route) => route.isFirst);
                // Reset tab to home (index 0)
                if (context.mounted) {
                  final homeProvider = context.read<ProductProvider>();
                  homeProvider.showAllProducts();
                }
              },
              child: const Text('Continue Shopping'),
            ),
            ElevatedButton(
              onPressed: () {
                Navigator.pop(context); // Close dialog
                // Navigate to payment screen
                if (orderProvider.currentOrder != null) {
                  Navigator.pushReplacement(
                    context,
                    MaterialPageRoute(
                      builder: (_) => PaymentScreen(
                        order: orderProvider.currentOrder!,
                      ),
                    ),
                  );
                } else {
                  Navigator.pop(context); // Return to home
                }
              },
              child: const Text('Proceed to Payment'),
            ),
          ],
        ),
      );
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(orderProvider.errorMessage ?? 'Failed to place order'),
          backgroundColor: AppColors.error,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Checkout'),
        elevation: 0,
        backgroundColor: Colors.transparent,
      ),
      body: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.all(AppSpacing.md),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Order Summary
              _buildOrderSummary(),

              const SizedBox(height: AppSpacing.xl),

              // Delivery Address
              _buildDeliveryAddress(),

              const SizedBox(height: AppSpacing.xl),

              // Terms
              _buildTermsCheckbox(),

              const SizedBox(height: AppSpacing.xl),

              // Place Order Button
              _buildPlaceOrderButton(),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildOrderSummary() {
    return Consumer<CartProvider>(
      builder: (context, cartProvider, _) {
        return Card(
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.md),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Order Summary',
                  style: Theme.of(context).textTheme.titleLarge,
                ),
                const SizedBox(height: AppSpacing.md),
                ...cartProvider.items.map((item) {
                  return Padding(
                    padding: const EdgeInsets.symmetric(vertical: AppSpacing.sm),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(item.product.name),
                              Text(
                                '${item.quantity} x ₱${item.product.price.toStringAsFixed(2)}',
                                style: const TextStyle(
                                  fontSize: AppFontSizes.sm,
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Text(
                          '₱${item.totalPrice.toStringAsFixed(2)}',
                          style: const TextStyle(fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                  );
                }),
                const Divider(height: AppSpacing.lg),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Subtotal:'),
                    Text('₱${cartProvider.subtotal.toStringAsFixed(2)}'),
                  ],
                ),
                const SizedBox(height: AppSpacing.sm),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Delivery Fee:'),
                    Text('₱${cartProvider.deliveryFee.toStringAsFixed(2)}'),
                  ],
                ),
                const SizedBox(height: AppSpacing.sm),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'Total:',
                      style: TextStyle(
                        fontSize: AppFontSizes.lg,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    Text(
                      '₱${cartProvider.total.toStringAsFixed(2)}',
                      style: const TextStyle(
                        fontSize: AppFontSizes.lg,
                        fontWeight: FontWeight.w600,
                        color: AppColors.primary,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  void _showAddressPicker() {
    showDialog(
      context: context,
      builder: (_) => AlertDialog(
        title: const Text('Quick Address Selection'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              ListTile(
                title: const Text('Ermita, Manila'),
                onTap: () {
                  _addressController.text = 'Ermita, Manila';
                  Navigator.pop(context);
                },
              ),
              ListTile(
                title: const Text('Malate, Manila'),
                onTap: () {
                  _addressController.text = 'Malate, Manila';
                  Navigator.pop(context);
                },
              ),
              ListTile(
                title: const Text('Intramuros, Manila'),
                onTap: () {
                  _addressController.text = 'Intramuros, Manila';
                  Navigator.pop(context);
                },
              ),
              ListTile(
                title: const Text('Paco, Manila'),
                onTap: () {
                  _addressController.text = 'Paco, Manila';
                  Navigator.pop(context);
                },
              ),
              ListTile(
                title: const Text('Tondo, Manila'),
                onTap: () {
                  _addressController.text = 'Tondo, Manila';
                  Navigator.pop(context);
                },
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Cancel'),
          ),
        ],
      ),
    );
  }

  Widget _buildDeliveryAddress() {
    return Form(
      key: _formKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Delivery Address',
            style: TextStyle(
              fontFamily: 'Poppins',
              fontSize: AppFontSizes.lg,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          TextFormField(
            controller: _addressController,
            maxLines: 3,
            validator: (value) {
              if (value?.isEmpty ?? true) {
                return 'Delivery address is required';
              }
              if (value!.length < 10) {
                return 'Please enter a complete address';
              }
              return null;
            },
            decoration: InputDecoration(
              hintText: 'Enter your delivery address...',
              prefixIcon: const Icon(Icons.location_on_outlined),
              suffixIcon: IconButton(
                icon: const Icon(Icons.location_on),
                onPressed: _showAddressPicker,
                tooltip: 'Select from saved addresses',
              ),
            ),
          ),
        ],
      ),
    );
  }  Widget _buildTermsCheckbox() {
    return CheckboxListTile(
      value: _agreeToTerms,
      onChanged: (value) {
        setState(() {
          _agreeToTerms = value ?? false;
        });
      },
      contentPadding: EdgeInsets.zero,
      title: const Text(
        'I agree to the delivery terms and conditions',
        style: TextStyle(fontSize: AppFontSizes.sm),
      ),
      controlAffinity: ListTileControlAffinity.leading,
    );
  }

  Widget _buildPlaceOrderButton() {
    return Consumer<OrderProvider>(
      builder: (context, orderProvider, _) {
        return SizedBox(
          width: double.infinity,
          child: ElevatedButton(
            onPressed: orderProvider.isLoading ? null : _handlePlaceOrder,
            child: orderProvider.isLoading
                ? const SizedBox(
                    height: 20,
                    width: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      valueColor: AlwaysStoppedAnimation(Colors.white),
                    ),
                  )
                : const Text(AppStrings.placeOrder),
          ),
        );
      },
    );
  }
}
