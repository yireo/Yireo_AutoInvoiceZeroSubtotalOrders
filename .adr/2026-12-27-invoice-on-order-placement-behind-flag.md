# Invoice free orders on placement, behind a separate setting

- Date: 2026-12-27
- Status: Accepted

## Context
The cron job only invoices free orders every 5 minutes, so these orders stay in the status "Pending" for a while after checkout.

## Decision
The observer `Observer\InvoiceOnPlacement` listens to `checkout_submit_all_after` (registered in `etc/events.xml`). At that moment the order is saved, which `sales_order_place_after` does not guarantee. It also handles the `orders` of a multishipping checkout. It calls `Model\OrderInvoicer::process()` when both `yireo_auto_invoice_zero_subtotal_orders/general/enabled` and the new `yireo_auto_invoice_zero_subtotal_orders/general/invoice_on_placement` are enabled for the store of the order.

The new setting defaults to `0` so that upgrading does not change behavior. Failures are logged and swallowed so that placing an order is never blocked. The cron job stays active as a fallback for failed or missed orders (for instance orders created in the backend).

## Consequences
- Backward compatibility: none, the new setting is disabled by default.
- Configuration, events: new config path `yireo_auto_invoice_zero_subtotal_orders/general/invoice_on_placement` (store scope, shown only when the module is enabled), new observer on `checkout_submit_all_after`, new method `Config\Config::isInvoiceOnPlacementEnabled(int $storeId): bool`.
- Behavior: with the setting enabled, a free order is `processing` right after checkout, with an invoice and the history comment "Automatically invoiced".

## Upgrade notes
Enable "Invoice Immediately on Order Placement" under Stores > Configuration > Yireo > Yireo Auto Invoice Zero Subtotal Orders to get instant invoicing.
