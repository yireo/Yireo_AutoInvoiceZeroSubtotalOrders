# Only invoice free payment orders with a zero grand total, behind an own setting

- Date: 2026-12-27
- Status: Accepted

## Context
Magento 2.4.0 removed the option "Zero Subtotal Checkout > Automatically Invoice All Items" (`payment/free/payment_action`). Bringing it back as a plain cron job that invoices "zero subtotal" orders marked orders with shipping costs or other payment methods as paid.

## Decision
- An order is only invoiced when its payment method is `free`, its base grand total is zero (within `0.0001`), its state is `new`, its status equals the configured `payment/free/order_status`, and `Order::canInvoice()` is true. A missing grand total is never treated as zero.
- The module has its own store-scoped setting `yireo_auto_invoice_zero_subtotal_orders/general/enabled`, disabled by default, instead of following a core option that no longer exists.
- Work is done by cron every 5 minutes, in pages of 100 orders with a lock, and a failing order is logged without stopping the others.

## Consequences
- Backward compatibility: breaking since 2.0.0, because automatic invoicing must be enabled explicitly after upgrading.
- Configuration: `yireo_auto_invoice_zero_subtotal_orders/general/enabled`, ACL resource `Yireo_AutoInvoiceZeroSubtotalOrders::config`.
- Behavior: only truly free orders are marked as paid.
