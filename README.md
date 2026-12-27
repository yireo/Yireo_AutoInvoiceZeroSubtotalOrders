# Yireo AutoInvoiceZeroSubtotalOrders

<!-- badges.specs.start -->
<div class="github-specs-badges">

![Magento version](https://img.shields.io/badge/Magento-2.4.6%20%7C%202.4.9-orange)
![PHP version](https://img.shields.io/badge/PHP-8.2%E2%80%938.5-777BB4)
![License](https://img.shields.io/badge/License-OSL--3.0-blue)
![Latest Version](https://img.shields.io/packagist/v/yireo/magento2-auto-invoice-zero-subtotal-orders)

</div>
<!-- badges.specs.end -->


**The option "Payment Methods > Zero Subtotal Checkout > Automatically Invoice All Items" (`payment/free/payment_action`) was removed in 2.4.0. This module brings back the automatic invoicing of free orders via cron.**

### Installation
```bash
composer require yireo/magento2-auto-invoice-zero-subtotal-orders
bin/magento module:enable Yireo_AutoInvoiceZeroSubtotalOrders
```

### Configuration
The module is disabled by default. Enable it under **Stores > Configuration > Yireo > Yireo Auto Invoice Zero Subtotal Orders**, per store view if needed:

| Setting | Path | Default |
|---|---|---|
| Enabled | `yireo_auto_invoice_zero_subtotal_orders/general/enabled` | No |
| Invoice Immediately on Order Placement | `yireo_auto_invoice_zero_subtotal_orders/general/invoice_on_placement` | No |

### How it works
Every 5 minutes, a cron job looks for orders that:

- were placed with the payment method **No Payment Information Required** (`free`);
- have a grand total of zero;
- have the state `new` and the order status configured under **Zero Subtotal Checkout > New Order Status** (`payment/free/order_status`);
- can still be invoiced (not on hold, not in payment review, not canceled).

These orders are invoiced offline. Results and errors are logged to `var/log/yireo_auto_invoice_zero_subtotal_orders.log`.

### Invoice immediately on order placement
When **Invoice Immediately on Order Placement** is enabled, qualifying orders are invoiced right after checkout (event `checkout_submit_all_after`), using the same rules as the cron job. A failure never blocks the placement of the order; the cron job stays active as a fallback.

### Command line
```bash
bin/magento yireo:auto-invoice:run
bin/magento yireo:auto-invoice:run --order=000000123
```

The command uses the same rules and settings as the cron job, prints the number of invoiced, skipped and failed orders and exits with a failure code when an order fails, the order does not exist or the cron job is already running.

### User stories
The behavior is described and linked to its tests in the [stories](stories) folder.

## Current status

<!-- badges.test.start -->
<div class="github-pipeline-badges">

![Static Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_AutoInvoiceZeroSubtotalOrders/static-tests.yml?label=static-tests)
![Unit Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_AutoInvoiceZeroSubtotalOrders/unit-tests.yml?label=unit-tests)
![Integration Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_AutoInvoiceZeroSubtotalOrders/integration-tests.yml?label=integration-tests)
![Playwright](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_AutoInvoiceZeroSubtotalOrders/playwright.yml?label=playwright)
![DI Compilation](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_AutoInvoiceZeroSubtotalOrders/compile.yml?label=compile)

</div>
<!-- badges.test.end -->
