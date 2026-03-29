/// lib/screens/customer/receipt_screen.dart - Order Receipt Display
library;

import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../config/app_constants.dart';
import '../../models/payment/receipt_model.dart';

class ReceiptScreen extends StatelessWidget {
  final ReceiptModel receipt;
  
  const ReceiptScreen({
    super.key,
    required this.receipt,
  });

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Receipt'),
        elevation: 0,
        backgroundColor: Colors.transparent,
        actions: [
          IconButton(
            icon: const Icon(Icons.share),
            onPressed: () {
              // TODO: Implement share receipt
            },
          ),
          IconButton(
            icon: const Icon(Icons.print),
            onPressed: () {
              // TODO: Implement print receipt
            },
          ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(AppSpacing.md),
        child: Column(
          children: [
            // Receipt Container
            Container(
              decoration: BoxDecoration(
                color: Colors.white,
                border: Border.all(color: AppColors.borderColor),
                borderRadius: BorderRadius.circular(12),
              ),
              padding: const EdgeInsets.all(AppSpacing.lg),
              child: Column(
                children: [
                  // Store Header
                  _buildStoreHeader(),
                  const SizedBox(height: AppSpacing.lg),
                  
                  // Receipt Number and Date
                  _buildReceiptInfo(),
                  const SizedBox(height: AppSpacing.lg),
                  const Divider(thickness: 1),
                  const SizedBox(height: AppSpacing.md),
                  
                  // Customer Info
                  _buildCustomerInfo(),
                  const SizedBox(height: AppSpacing.lg),
                  const Divider(thickness: 1),
                  const SizedBox(height: AppSpacing.md),
                  
                  // Order Items
                  _buildOrderItems(),
                  const SizedBox(height: AppSpacing.lg),
                  const Divider(thickness: 2),
                  const SizedBox(height: AppSpacing.md),
                  
                  // Totals
                  _buildTotals(),
                  const SizedBox(height: AppSpacing.lg),
                  const Divider(thickness: 1),
                  const SizedBox(height: AppSpacing.md),
                  
                  // Payment Method
                  _buildPaymentMethod(),
                  const SizedBox(height: AppSpacing.lg),
                  
                  // Footer Message
                  _buildFooter(),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.xl),
            
            // Action Buttons
            Row(
              children: [
                Expanded(
                  child: ElevatedButton(
                    onPressed: () {
                      Navigator.pop(context);
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.primary,
                    ),
                    child: const Text('Back'),
                  ),
                ),
                const SizedBox(width: AppSpacing.md),
                Expanded(
                  child: OutlinedButton(
                    onPressed: () {
                      // TODO: Implement continue shopping
                    },
                    child: const Text('Continue Shopping'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: AppSpacing.xl),
          ],
        ),
      ),
    );
  }

  Widget _buildStoreHeader() {
    return Column(
      children: [
        Text(
          receipt.storeName,
          style: const TextStyle(
            fontSize: AppFontSizes.xl,
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: AppSpacing.sm),
        Text(
          receipt.storeAddress,
          style: const TextStyle(
            fontSize: AppFontSizes.sm,
            color: AppColors.textSecondary,
          ),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: AppSpacing.xs),
        Text(
          receipt.storePhone,
          style: const TextStyle(
            fontSize: AppFontSizes.sm,
            color: AppColors.textSecondary,
          ),
        ),
      ],
    );
  }

  Widget _buildReceiptInfo() {
    final formatter = DateFormat('dd/MM/yyyy HH:mm');
    return Column(
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            const Text(
              'Receipt #',
              style: TextStyle(
                fontSize: AppFontSizes.base,
                fontWeight: FontWeight.w500,
              ),
            ),
            Text(
              receipt.receiptNumber,
              style: const TextStyle(
                fontSize: AppFontSizes.base,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
        const SizedBox(height: AppSpacing.sm),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            const Text(
              'Order #',
              style: TextStyle(
                fontSize: AppFontSizes.base,
                fontWeight: FontWeight.w500,
              ),
            ),
            Text(
              receipt.orderCode,
              style: const TextStyle(
                fontSize: AppFontSizes.base,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
        const SizedBox(height: AppSpacing.sm),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            const Text(
              'Date & Time',
              style: TextStyle(
                fontSize: AppFontSizes.base,
                fontWeight: FontWeight.w500,
              ),
            ),
            Text(
              formatter.format(receipt.issuedAt),
              style: const TextStyle(
                fontSize: AppFontSizes.base,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildCustomerInfo() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Customer Information',
          style: TextStyle(
            fontSize: AppFontSizes.base,
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        Row(
          children: [
            const SizedBox(
              width: 60,
              child: Text(
                'Name',
                style: TextStyle(fontSize: AppFontSizes.sm),
              ),
            ),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Text(
                receipt.customerName,
                style: const TextStyle(
                  fontSize: AppFontSizes.sm,
                  fontWeight: FontWeight.w500,
                ),
                overflow: TextOverflow.ellipsis,
                maxLines: 2,
              ),
            ),
          ],
        ),
        const SizedBox(height: AppSpacing.sm),
        Row(
          children: [
            const SizedBox(
              width: 60,
              child: Text(
                'Email',
                style: TextStyle(fontSize: AppFontSizes.sm),
              ),
            ),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Text(
                receipt.customerEmail,
                style: const TextStyle(
                  fontSize: AppFontSizes.sm,
                  fontWeight: FontWeight.w500,
                ),
                overflow: TextOverflow.ellipsis,
                maxLines: 2,
              ),
            ),
          ],
        ),
        const SizedBox(height: AppSpacing.sm),
        Row(
          children: [
            const SizedBox(
              width: 60,
              child: Text(
                'Phone',
                style: TextStyle(fontSize: AppFontSizes.sm),
              ),
            ),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Text(
                receipt.customerPhone,
                style: const TextStyle(
                  fontSize: AppFontSizes.sm,
                  fontWeight: FontWeight.w500,
                ),
                overflow: TextOverflow.ellipsis,
                maxLines: 2,
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildOrderItems() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Order Items',
          style: TextStyle(
            fontSize: AppFontSizes.base,
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        Column(
          children: receipt.items.map(
            (item) => Padding(
              padding: const EdgeInsets.symmetric(vertical: AppSpacing.sm),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          item.productName,
                          style: const TextStyle(fontSize: AppFontSizes.sm),
                        ),
                        Text(
                          'x${item.quantity} @ ₱${item.productPrice.toStringAsFixed(2)}',
                          style: const TextStyle(
                            fontSize: AppFontSizes.xs,
                            color: AppColors.textSecondary,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Text(
                    '₱${item.totalPrice.toStringAsFixed(2)}',
                    style: const TextStyle(
                      fontSize: AppFontSizes.sm,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
            ),
          ).toList(),
        ),
      ],
    );
  }

  Widget _buildTotals() {
    return Column(
      children: [
        _buildTotalRow('Subtotal', receipt.subtotal),
        if (receipt.discountAmount > 0) ...[
          const SizedBox(height: AppSpacing.sm),
          _buildTotalRow('Discount', -receipt.discountAmount, isDiscount: true),
        ],
        const SizedBox(height: AppSpacing.sm),
        _buildTotalRow('Delivery Fee', receipt.deliveryFee),
        if (receipt.taxAmount > 0) ...[
          const SizedBox(height: AppSpacing.sm),
          _buildTotalRow('Tax', receipt.taxAmount),
        ],
        const SizedBox(height: AppSpacing.md),
        _buildTotalRow(
          'Total Amount',
          receipt.totalAmount,
          isBold: true,
          isTotal: true,
        ),
      ],
    );
  }

  Widget _buildTotalRow(
    String label,
    double amount, {
    bool isBold = false,
    bool isDiscount = false,
    bool isTotal = false,
  }) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: isTotal ? AppFontSizes.base : AppFontSizes.sm,
            fontWeight: isBold ? FontWeight.w600 : FontWeight.w500,
          ),
        ),
        Text(
          '₱${amount.abs().toStringAsFixed(2)}',
          style: TextStyle(
            fontSize: isTotal ? AppFontSizes.base : AppFontSizes.sm,
            fontWeight: isBold ? FontWeight.w700 : FontWeight.w600,
            color: isDiscount ? AppColors.success : AppColors.textPrimary,
          ),
        ),
      ],
    );
  }

  Widget _buildPaymentMethod() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Payment Details',
          style: TextStyle(
            fontSize: AppFontSizes.base,
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            const Text(
              'Payment Method',
              style: TextStyle(fontSize: AppFontSizes.sm),
            ),
            Text(
              receipt.paymentMethod,
              style: const TextStyle(
                fontSize: AppFontSizes.sm,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
        if (receipt.transactionId != null) ...[
          const SizedBox(height: AppSpacing.sm),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Transaction ID',
                style: TextStyle(fontSize: AppFontSizes.sm),
              ),
              Text(
                receipt.transactionId!,
                style: const TextStyle(
                  fontSize: AppFontSizes.xs,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ],
          ),
        ],
        if (receipt.amountTendered != null && receipt.amountTendered! > 0) ...[
          const SizedBox(height: AppSpacing.sm),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Amount Tendered',
                style: TextStyle(fontSize: AppFontSizes.sm),
              ),
              Text(
                '₱${receipt.amountTendered!.toStringAsFixed(2)}',
                style: const TextStyle(
                  fontSize: AppFontSizes.sm,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ],
          ),
        ],
        if (receipt.changeAmount != null && receipt.changeAmount! > 0) ...[
          const SizedBox(height: AppSpacing.sm),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Change',
                style: TextStyle(
                  fontSize: AppFontSizes.sm,
                  fontWeight: FontWeight.w600,
                  color: AppColors.success,
                ),
              ),
              Text(
                '₱${receipt.changeAmount!.toStringAsFixed(2)}',
                style: const TextStyle(
                  fontSize: AppFontSizes.sm,
                  fontWeight: FontWeight.w700,
                  color: AppColors.success,
                ),
              ),
            ],
          ),
        ],
      ],
    );
  }

  Widget _buildFooter() {
    return Column(
      children: [
        Container(
          padding: const EdgeInsets.all(AppSpacing.md),
          decoration: BoxDecoration(
            color: AppColors.primary.withOpacity(0.1),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Column(
            children: [
              const Icon(
                Icons.check_circle,
                color: AppColors.success,
                size: 32,
              ),
              const SizedBox(height: AppSpacing.sm),
              Text(
                receipt.status,
                style: const TextStyle(
                  fontSize: AppFontSizes.base,
                  fontWeight: FontWeight.w600,
                  color: AppColors.success,
                ),
              ),
              const SizedBox(height: AppSpacing.sm),
              const Text(
                'Thank you for your order!\nWe appreciate your business.',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: AppFontSizes.sm,
                  color: AppColors.textSecondary,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
