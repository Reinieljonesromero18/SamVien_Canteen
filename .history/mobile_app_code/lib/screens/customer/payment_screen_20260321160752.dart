/// lib/screens/customer/payment_screen.dart - Payment Processing
library;

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../config/app_constants.dart';
import '../../models/order/order_model.dart';
import '../../models/payment/payment_model.dart';
import '../../models/payment/receipt_model.dart';
import '../../services/payment_service.dart';
import '../../providers/auth_provider.dart';
import '../../providers/cart_provider.dart';
import 'receipt_screen.dart';

class PaymentScreen extends StatefulWidget {
  final OrderModel order;

  const PaymentScreen({
    super.key,
    required this.order,
  });

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen> {
  final PaymentService _paymentService = PaymentService();
  
  int _selectedDiscountIndex = 0;
  late TextEditingController _customerPaymentController;
  
  double _originalAmount = 0;
  double _discountAmount = 0;
  double _finalAmount = 0;
  double _changeAmount = 0;
  
  bool _isProcessing = false;
  bool _isVerifyingPayment = false;
  String? _currentPaymentOrderCode;
  String? _currentPaymentCustomerId;
  String? _currentPaypalToken;
  String? _currentPaymentId;

  @override
  void initState() {
    super.initState();
    _selectedDiscountIndex = 0;
    _customerPaymentController = TextEditingController();
    
    // Calculate original amount - use total if available, otherwise calculate from subtotal + delivery
    if (widget.order.total > 0) {
      _originalAmount = widget.order.total;
    } else {
      // Fallback: calculate from subtotal and delivery fee
      _originalAmount = widget.order.subtotal + widget.order.deliveryFee;
    }
    
    _finalAmount = _originalAmount;
  }

  @override
  void dispose() {
    _customerPaymentController.dispose();
    super.dispose();
  }

  void _calculateDiscount(int discountIndex) {
    final discount = DiscountOption.options[discountIndex];
    setState(() {
      _selectedDiscountIndex = discountIndex;
      _discountAmount = (_originalAmount * discount.percentage) / 100;
      _finalAmount = _originalAmount - _discountAmount;
      _customerPaymentController.clear();
      _changeAmount = 0;
    });
  }

  void _calculateChange() {
    final customerPayment = double.tryParse(_customerPaymentController.text) ?? 0;
    setState(() {
      _changeAmount = customerPayment > _finalAmount
          ? customerPayment - _finalAmount
          : 0;
    });
  }

  Future<void> _processPayment(String method) async {
    if (method == 'cash' && _customerPaymentController.text.isEmpty) {
      _showErrorSnackBar('Please enter amount paid by customer');
      return;
    }

    setState(() => _isProcessing = true);

    try {
      PaymentResponse response;
      final authProvider = context.read<AuthProvider>();
      final selectedDiscount = DiscountOption.options[_selectedDiscountIndex];

      if (method == 'cash') {
        response = await _paymentService.processCashPayment(
          orderCode: widget.order.code,
          customerId: widget.order.customerId,
          amount: _finalAmount,
          discountType: selectedDiscount.type,
          discountPercentage: selectedDiscount.percentage,
          discountAmount: _discountAmount,
          customerPayment: double.parse(_customerPaymentController.text),
        );

        if (!mounted) return;

        if (response.success) {
          _showSuccessDialog(method);
        } else {
          _showErrorSnackBar(response.message);
        }
      } else if (method == 'cod') {
        response = await _paymentService.processCashOnDelivery(
          orderCode: widget.order.code,
          customerId: widget.order.customerId,
          amount: _finalAmount,
        );

        if (!mounted) return;

        if (response.success) {
          _showSuccessDialog(method);
        } else {
          _showErrorSnackBar(response.message);
        }
      } else {
        // PayPal Payment Flow
        await _processPayPalPayment(authProvider, selectedDiscount);
      }
    } catch (e) {
      if (mounted) {
        _showErrorSnackBar('Payment error: ${e.toString()}');
      }
    } finally {
      if (mounted) {
        setState(() => _isProcessing = false);
      }
    }
  }

  /// Handle complete PayPal payment flow
  Future<void> _processPayPalPayment(
    AuthProvider authProvider,
    DiscountOption selectedDiscount,
  ) async {
    print('💳 [PAYMENT FLOW] Starting PayPal payment flow for order ${widget.order.code}');

    try {
      // Step 1: Initiate PayPal payment with backend
      print('📦 [PAYMENT FLOW] Step 1: Initiating PayPal payment with backend...');
      
      final initiateResponse = await _paymentService.initiatePayPalPayment(
        orderCode: widget.order.code,
        customerId: widget.order.customerId,
        amount: _finalAmount,
        discountType: selectedDiscount.type,
        discountPercentage: selectedDiscount.percentage,
        discountAmount: _discountAmount,
        customerName: authProvider.user?.name ?? 'Customer',
      );

      if (!mounted) return;

      if (!initiateResponse.success) {
        print('❌ [PAYMENT FLOW] Failed to initiate PayPal payment');
        _showErrorSnackBar('Failed to initiate PayPal payment: ${initiateResponse.message}');
        setState(() => _isProcessing = false);
        return;
      }

      final paypalToken = initiateResponse.message; // Token from backend
      if (paypalToken.isEmpty) {
        print('❌ [PAYMENT FLOW] No PayPal token received from backend');
        _showErrorSnackBar('No PayPal token received. Please try again.');
        setState(() => _isProcessing = false);
        return;
      }

      // Save current order info and PayPal token for verification later
      _currentPaymentOrderCode = widget.order.code;
      _currentPaymentCustomerId = widget.order.customerId;
      _currentPaypalToken = paypalToken;  // SAVE THE TOKEN
      _currentPaymentId = initiateResponse.payment?.paymentId;  // SAVE PAYMENT ID

      // Step 2: Show processing dialog and open PayPal
      print('🌐 [PAYMENT FLOW] Step 2: Opening PayPal checkout...');
      
      if (!mounted) return;
      _showPaymentProcessingDialog('Opening PayPal...');

      // Open PayPal app/website with token
      final paypalOpened = await _paymentService.openPayPalCheckout(paypalToken);

      if (!mounted) return;
      Navigator.pop(context); // Close processing dialog

      if (!paypalOpened) {
        print('❌ [PAYMENT FLOW] Failed to open PayPal');
        _showErrorSnackBar('Failed to open PayPal. Please check your PayPal app or try again.');
        setState(() => _isProcessing = false);
        return;
      }

      // Step 3: Perform payment verification
      print('✅ [PAYMENT FLOW] Step 3: PayPal returned. Verifying payment...');
      
      if (!mounted) return;
      _showPaymentProcessingDialog('Verifying payment...');

      setState(() => _isVerifyingPayment = true);

      // Wait a moment for PayPal to process, then verify
      await Future.delayed(const Duration(seconds: 2));

      // Verify payment with backend
      final verifyResponse = await _paymentService.handlePayPalReturn(
        orderCode: widget.order.code,
        customerId: widget.order.customerId,
        paymentId: _currentPaymentId,
        paypalToken: _currentPaypalToken,  // PASS THE PAYPAL TOKEN
      );

      if (!mounted) return;
      Navigator.pop(context); // Close verification dialog

      setState(() => _isVerifyingPayment = false);

      // Step 4: Handle verification result
      print('📊 [PAYMENT FLOW] Step 4: Verification result - ${verifyResponse.success}');
      
      if (verifyResponse.success) {
        print('✅ [PAYMENT FLOW] PayPal payment verified successfully');
        _showSuccessDialog('paypal');
      } else {
        // Payment might still be pending on PayPal side
        print('⚠️ [PAYMENT FLOW] Payment verification pending or failed');
        _showPaymentPendingDialog(verifyResponse.message);
      }
    } catch (e) {
      if (mounted) {
        Navigator.pop(context, null); // Close any open dialogs
        print('❌ [PAYMENT FLOW] Exception: $e');
        _showErrorSnackBar('Payment error: ${e.toString()}');
      }
    } finally {
      if (mounted) {
        setState(() {
          _isProcessing = false;
          _isVerifyingPayment = false;
        });
      }
    }
  }

  void _showSuccessDialog(String method) {
    String title = 'Payment Successful!';
    String message = '';

    if (method == 'cash') {
      message = 'Your cash payment has been processed.\nChange: ₱${_changeAmount.toStringAsFixed(2)}';
    } else if (method == 'cod') {
      message = 'Cash on Delivery scheduled successfully!\nYou will pay ₱${_finalAmount.toStringAsFixed(2)} upon delivery.';
    } else {
      message = 'PayPal payment initiated. Please complete the payment on PayPal.';
    }

    final authProvider = context.read<AuthProvider>();
    final cartProvider = context.read<CartProvider>();
    
    // Generate receipt
    final receipt = ReceiptModel(
      id: widget.order.id,
      receiptNumber: 'RCP-${widget.order.code}',
      orderCode: widget.order.code,
      customerId: widget.order.customerId,
      customerName: authProvider.user?.name ?? 'Guest',
      customerEmail: authProvider.user?.email ?? '',
      customerPhone: authProvider.user?.phone ?? '',
      items: widget.order.items,
      subtotal: widget.order.subtotal,
      deliveryFee: widget.order.deliveryFee,
      discountAmount: _discountAmount,
      taxAmount: 0, // Calculate from backend
      totalAmount: _finalAmount,
      paymentMethod: method == 'cash' 
          ? 'Cash' 
          : method == 'cod' 
              ? 'Cash on Delivery' 
              : 'PayPal',
      transactionId: 'TXN-${DateTime.now().millisecondsSinceEpoch}',
      amountTendered: method == 'cash' ? double.parse(_customerPaymentController.text) : null,
      changeAmount: method == 'cash' ? _changeAmount : null,
      status: 'Completed',
      issuedAt: DateTime.now(),
    );

    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => AlertDialog(
        title: Text(title),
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
              'Order #${widget.order.code}',
              style: Theme.of(context).textTheme.titleLarge,
            ),
            const SizedBox(height: AppSpacing.md),
            Text(
              message,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: AppFontSizes.lg),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.pop(context); // Close dialog
              // Clear cart now that payment is complete
              cartProvider.clearCart();
              // Show receipt
              Navigator.of(context).pushReplacement(
                MaterialPageRoute(
                  builder: (_) => ReceiptScreen(receipt: receipt),
                ),
              );
            },
            child: const Text('View Receipt'),
          ),
        ],
      ),
    );
  }

  void _showErrorSnackBar(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: AppColors.error,
        duration: const Duration(seconds: 3),
      ),
    );
  }

  void _showPaymentProcessingDialog(String title) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => AlertDialog(
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const CircularProgressIndicator(
              valueColor: AlwaysStoppedAnimation(AppColors.primary),
            ),
            const SizedBox(height: AppSpacing.lg),
            Text(
              title,
              style: Theme.of(context).textTheme.titleMedium,
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }

  void _showPaymentPendingDialog(String message) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => AlertDialog(
        title: const Text('Payment Pending'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              Icons.hourglass_empty,
              color: Colors.orange[600],
              size: 60,
            ),
            const SizedBox(height: AppSpacing.md),
            Text(
              message.isEmpty 
                  ? 'Your payment is being processed. Please check your PayPal account for confirmation.'
                  : message,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: AppFontSizes.base),
            ),
            const SizedBox(height: AppSpacing.md),
            Text(
              'Order #${widget.order.code}',
              style: Theme.of(context).textTheme.titleSmall,
              textAlign: TextAlign.center,
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.pop(context);
              Navigator.pop(context); // Return to order listing
            },
            child: const Text('Back to Orders'),
          ),
        ],
      ),
    );
  }

  void _showPayPalPendingDialog() {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => AlertDialog(
        title: const Text('PayPal Payment Pending'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.hourglass_empty,
              color: AppColors.primary,
              size: 80,
            ),
            const SizedBox(height: AppSpacing.md),
            Text(
              'Order #${widget.order.code}',
              style: Theme.of(context).textTheme.titleLarge,
            ),
            const SizedBox(height: AppSpacing.md),
            const Text(
              'PayPal has been opened. Please complete your payment in the PayPal app or website.\n\n'
              'Your order will be updated once payment is confirmed.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: AppFontSizes.lg),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.pop(context); // Close dialog
              Navigator.pop(context); // Return to order listing
            },
            child: const Text('OK'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Process Payment'),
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
              const SizedBox(height: AppSpacing.lg),

              // Discount Section
              _buildDiscountSection(),
              const SizedBox(height: AppSpacing.lg),

              // Amount Summary
              _buildAmountSummary(),
              const SizedBox(height: AppSpacing.lg),

              // Cash Payment Section - Hidden
              // _buildCashPaymentSection(),
              // const SizedBox(height: AppSpacing.lg),

              // Payment Methods
              _buildPaymentMethods(),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildOrderSummary() {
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
            ...widget.order.items.map((item) {
              return Padding(
                padding: const EdgeInsets.symmetric(vertical: AppSpacing.sm),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(item.productName),
                          Text(
                            '${item.quantity} x ₱${item.productPrice.toStringAsFixed(2)}',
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
                Text('₱${widget.order.subtotal.toStringAsFixed(2)}'),
              ],
            ),
            const SizedBox(height: AppSpacing.sm),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('Delivery Fee:'),
                Text('₱${widget.order.deliveryFee.toStringAsFixed(2)}'),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDiscountSection() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.md),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Select Discount Type',
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: AppSpacing.md),
            DropdownButton<int>(
              value: _selectedDiscountIndex,
              isExpanded: true,
              items: List.generate(DiscountOption.options.length, (index) {
                final discount = DiscountOption.options[index];
                return DropdownMenuItem<int>(
                  value: index,
                  child: Text(discount.label),
                );
              }),
              onChanged: (int? value) {
                if (value != null) {
                  _calculateDiscount(value);
                }
              },
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildAmountSummary() {
    final selectedDiscount = DiscountOption.options[_selectedDiscountIndex];
    return Card(
      color: AppColors.background,
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.md),
        child: Column(
          children: [
            _buildAmountRow(
              'Original Amount:',
              '₱${_originalAmount.toStringAsFixed(2)}',
              Colors.black87,
            ),
            const SizedBox(height: AppSpacing.sm),
            if (_discountAmount > 0)
              Column(
                children: [
                  _buildAmountRow(
                    'Discount (${selectedDiscount.percentage.toStringAsFixed(0)}%):',
                    '- ₱${_discountAmount.toStringAsFixed(2)}',
                    AppColors.error,
                  ),
                  const SizedBox(height: AppSpacing.sm),
                ],
              ),
            Container(
              padding: const EdgeInsets.symmetric(vertical: AppSpacing.sm),
              decoration: BoxDecoration(
                border: Border(
                  top: BorderSide(color: Colors.grey[300]!),
                  bottom: BorderSide(color: Colors.grey[300]!),
                ),
              ),
              child: _buildAmountRow(
                'Final Amount:',
                '₱${_finalAmount.toStringAsFixed(2)}',
                AppColors.primary,
                isBold: true,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCashPaymentSection() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.md),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Cash Payment Details',
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: AppSpacing.md),
            TextFormField(
              controller: _customerPaymentController,
              keyboardType: TextInputType.number,
              decoration: InputDecoration(
                labelText: 'Amount Given by Customer (₱)',
                hintText: 'Enter amount customer paid',
                prefixIcon: const Icon(Icons.money),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
              ),
              onChanged: (_) => _calculateChange(),
            ),
            const SizedBox(height: AppSpacing.md),
            Container(
              padding: const EdgeInsets.all(AppSpacing.md),
              decoration: BoxDecoration(
                color: Colors.green[50],
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: AppColors.success),
              ),
              child: _buildAmountRow(
                'Change Amount:',
                '₱${_changeAmount.toStringAsFixed(2)}',
                AppColors.success,
                isBold: true,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildPaymentMethods() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Payment Method',
          style: Theme.of(context).textTheme.titleMedium,
        ),
        const SizedBox(height: AppSpacing.md),
        
        // Cash on Delivery
        _buildPaymentOption(
          method: 'cod',
          icon: '💰',
          title: 'Cash on Delivery',
          description: 'Pay when your order arrives',
          color: Colors.green,
        ),
        const SizedBox(height: AppSpacing.md),
        
        // Online Payment (PayPal)
        _buildPaymentOption(
          method: 'paypal',
          icon: '🔵',
          title: 'Online Payment (PayPal)',
          description: 'Secure payment through PayPal',
          color: Colors.blue[900]!,
        ),
      ],
    );
  }

  Widget _buildPaymentOption({
    required String method,
    required String icon,
    required String title,
    required String description,
    required Color color,
  }) {
    return Container(
      decoration: BoxDecoration(
        color: color.withOpacity(0.05),
        border: Border.all(color: color.withOpacity(0.3)),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: _isProcessing ? null : () => _processPayment(method),
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.md),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Text(
                      icon,
                      style: const TextStyle(fontSize: 28),
                    ),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            title,
                            style: const TextStyle(
                              fontSize: AppFontSizes.lg,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            description,
                            style: const TextStyle(
                              fontSize: AppFontSizes.sm,
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    if (_isProcessing)
                      const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          valueColor: AlwaysStoppedAnimation(AppColors.primary),
                        ),
                      )
                    else
                      Icon(
                        Icons.arrow_forward_ios,
                        color: color,
                        size: 16,
                      ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildAmountRow(
    String label,
    String amount,
    Color color, {
    bool isBold = false,
  }) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: TextStyle(
            fontWeight: isBold ? FontWeight.w600 : FontWeight.normal,
            fontSize: isBold ? AppFontSizes.lg : AppFontSizes.sm,
          ),
        ),
        Text(
          amount,
          style: TextStyle(
            color: color,
            fontWeight: isBold ? FontWeight.w700 : FontWeight.w600,
            fontSize: isBold ? AppFontSizes.lg : AppFontSizes.sm,
          ),
        ),
      ],
    );
  }
}
