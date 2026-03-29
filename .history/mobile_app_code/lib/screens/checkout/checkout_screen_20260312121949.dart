/// lib/screens/checkout/checkout_screen.dart
library;

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../providers/auth_provider.dart';
import '../../providers/cart_provider.dart';
import '../../services/rider_service.dart';
import '../../models/rider_model.dart';

class CheckoutScreen extends StatefulWidget {
  const CheckoutScreen({Key? key}) : super(key: key);

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  final RiderService _riderService = RiderService();
  bool _isLoading = false;
  String? _deliveryAddress;
  String _paymentMethod = 'Cash';
  bool _acceptTerms = false;

  @override
  void initState() {
    super.initState();
    final authProvider = context.read<AuthProvider>();
    _deliveryAddress = authProvider.user?.address;
  }

  Future<void> _proceedToPayment() async {
    if (_deliveryAddress?.isEmpty ?? true) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Please set a delivery address'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    if (!_acceptTerms) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Please accept terms and conditions'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    // Proceed to payment
    Navigator.pushNamed(context, '/payment');
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Checkout'),
        backgroundColor: Colors.deepOrange,
        elevation: 0,
      ),
      body: Consumer2<AuthProvider, CartProvider>(
        builder: (context, authProvider, cartProvider, child) {
          final user = authProvider.user;

          return SingleChildScrollView(
            child: Column(
              children: [
                // Order Summary
                Container(
                  color: Colors.deepOrange[50],
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Order Summary',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.bold,
                          color: Colors.deepOrange,
                        ),
                      ),
                      const SizedBox(height: 12),
                      _buildSummaryRow('Items', '${cartProvider.cartItems.length}'),
                      _buildSummaryRow(
                        'Subtotal',
                        '₱${cartProvider.totalPrice.toStringAsFixed(2)}',
                      ),
                      _buildSummaryRow('Delivery Fee', '₱50.00'),
                      const Divider(height: 16),
                      _buildSummaryRow(
                        'Total',
                        '₱${(cartProvider.totalPrice + 50).toStringAsFixed(2)}',
                        isBold: true,
                      ),
                    ],
                  ),
                ),

                Padding(
                  padding: const EdgeInsets.all(16.0),
                  child: Column(
                    children: [
                      // Customer Details Section
                      _buildSectionCard(
                        title: 'Delivery Details',
                        icon: Icons.person,
                        children: [
                          _buildDetailField('Name', user?.name ?? 'N/A'),
                          const SizedBox(height: 12),
                          _buildDetailField('Phone', user?.phone ?? 'N/A'),
                        ],
                      ),
                      const SizedBox(height: 16),

                      // Delivery Address Section
                      _buildSectionCard(
                        title: 'Delivery Address',
                        icon: Icons.location_on,
                        onEdit: () {
                          Navigator.pushNamed(context, '/profile').then((_) {
                            setState(() {
                              _deliveryAddress = authProvider.user?.address;
                            });
                          });
                        },
                        children: [
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: (_deliveryAddress?.isEmpty ?? true)
                                  ? Colors.red[50]
                                  : Colors.green[50],
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(
                                color: (_deliveryAddress?.isEmpty ?? true)
                                    ? Colors.red
                                    : Colors.green,
                              ),
                            ),
                            child: Text(
                              _deliveryAddress?.isNotEmpty ?? false
                                  ? _deliveryAddress!
                                  : 'No address set. Please update your profile.',
                              style: TextStyle(
                                fontSize: 14,
                                color: (_deliveryAddress?.isEmpty ?? true)
                                    ? Colors.red
                                    : Colors.black87,
                                height: 1.5,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 16),

                      // Payment Method Section
                      _buildSectionCard(
                        title: 'Payment Method',
                        icon: Icons.payment,
                        children: [
                          Column(
                            children: [
                              _buildPaymentOption('Cash', 'cash_icon.png'),
                              const Divider(),
                              _buildPaymentOption('Card', 'card_icon.png'),
                              const Divider(),
                              _buildPaymentOption('PayPal', 'paypal_icon.png'),
                            ],
                          ),
                        ],
                      ),
                      const SizedBox(height: 16),

                      // Delivery Instructions
                      _buildSectionCard(
                        title: 'Special Instructions (Optional)',
                        icon: Icons.note,
                        children: [
                          TextFormField(
                            maxLines: 3,
                            decoration: InputDecoration(
                              hintText:
                                  'e.g., Leave at door, Gate code: 1234, etc.',
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(8),
                              ),
                              filled: true,
                              fillColor: Colors.grey[50],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 16),

                      // Terms & Conditions
                      CheckboxListTile(
                        value: _acceptTerms,
                        onChanged: (value) {
                          setState(() => _acceptTerms = value ?? false);
                        },
                        title: const Text('I agree to the terms and conditions'),
                        controlAffinity: ListTileControlAffinity.leading,
                      ),

                      const SizedBox(height: 24),

                      // Proceed Button
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton.icon(
                          onPressed: (_deliveryAddress?.isEmpty ?? true) ||
                                  !_acceptTerms ||
                                  _isLoading
                              ? null
                              : _proceedToPayment,
                          icon: const Icon(Icons.shopping_cart_checkout),
                          label: Text(
                            _isLoading ? 'Processing...' : 'Proceed to Payment',
                            style: const TextStyle(fontSize: 16),
                          ),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.deepOrange,
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 14),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(8),
                            ),
                          ),
                        ),
                      ),

                      const SizedBox(height: 12),

                      // Continue Shopping Button
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton(
                          onPressed: () => Navigator.pop(context),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.grey[300],
                            foregroundColor: Colors.black87,
                            padding: const EdgeInsets.symmetric(vertical: 14),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(8),
                            ),
                          ),
                          child: const Text('Continue Shopping'),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _buildSummaryRow(String label, String value, {bool isBold = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: TextStyle(
              fontSize: isBold ? 16 : 14,
              fontWeight: isBold ? FontWeight.bold : FontWeight.normal,
            ),
          ),
          Text(
            value,
            style: TextStyle(
              fontSize: isBold ? 16 : 14,
              fontWeight: isBold ? FontWeight.bold : FontWeight.normal,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSectionCard({
    required String title,
    required IconData icon,
    required List<Widget> children,
    VoidCallback? onEdit,
  }) {
    return Container(
      decoration: BoxDecoration(
        border: Border.all(color: Colors.grey[300]!),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.deepOrange[50],
              borderRadius: const BorderRadius.only(
                topLeft: Radius.circular(12),
                topRight: Radius.circular(12),
              ),
            ),
            child: Row(
              children: [
                Icon(icon, color: Colors.deepOrange),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    title,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                      color: Colors.deepOrange,
                    ),
                  ),
                ),
                if (onEdit != null)
                  IconButton(
                    icon: const Icon(Icons.edit, color: Colors.deepOrange),
                    onPressed: onEdit,
                  ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(12),
            child: Column(children: children),
          ),
        ],
      ),
    );
  }

  Widget _buildDetailField(String label, String value) {
    return Row(
      children: [
        Expanded(
          flex: 1,
          child: Text(
            label,
            style: const TextStyle(
              fontSize: 12,
              color: Colors.grey,
            ),
          ),
        ),
        Expanded(
          flex: 2,
          child: Text(
            value,
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildPaymentOption(String method, String imagePath) {
    return RadioListTile<String>(
      value: method,
      groupValue: _paymentMethod,
      onChanged: (value) {
        setState(() => _paymentMethod = value ?? 'Cash');
      },
      title: Text(method),
      controlAffinity: ListTileControlAffinity.leading,
    );
  }
}
