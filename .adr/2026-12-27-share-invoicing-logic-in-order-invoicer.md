# Share the invoicing logic between cron, observer and CLI

- Date: 2026-12-27
- Status: Accepted

## Context
All logic lived in `Cron\AutoInvoice`. Invoicing at order placement and from the command line needs the very same eligibility rules and invoice creation. Duplicating them risks the entry points drifting apart, and a second entry point makes concurrent invoicing of the same order possible.

## Decision
The logic is split in two services:

- `Model\OrderInvoicer::process(OrderInterface)` checks eligibility (free payment method, zero base grand total, state `new`, configured free order status, `canInvoice()`), creates the offline invoice and logs the result. It returns `invoiced`, `skipped` or `failed` and never throws for a single order. It takes a lock per order and reloads the order after taking the lock, so cron, observer and CLI cannot create a second invoice for the same order.
- `Model\AutoInvoiceRunner` finds the candidate orders per enabled store (paged, with the global lock) via `run()` and handles one order via `runForOrder(string $incrementId)`.

`Cron\AutoInvoice` is now a thin wrapper around `AutoInvoiceRunner::run()`.

## Consequences
- Backward compatibility: `Cron\AutoInvoice` keeps its class name, method and cron job name. Its constructor changed.
- Changed method signatures: `Cron\AutoInvoice::__construct(...)` now only takes `AutoInvoiceRunner`; the constant `Cron\AutoInvoice::LOCK_NAME` moved to `Model\AutoInvoiceRunner::LOCK_NAME`.
- Configuration, DI: the dedicated logger (`Yireo\AutoInvoiceZeroSubtotalOrders\Logger\Logger`) is now injected into `Model\OrderInvoicer` and `Observer\InvoiceOnPlacement` instead of `Cron\AutoInvoice`. The log file stays `var/log/yireo_auto_invoice_zero_subtotal_orders.log`.
- Behavior: the configured free order status is now also checked per order, not only in the search query.

## Upgrade notes
Code that instantiates `Cron\AutoInvoice` with custom arguments or reads `Cron\AutoInvoice::LOCK_NAME` must use `Model\AutoInvoiceRunner` instead.
