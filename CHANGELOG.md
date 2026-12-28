# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.1.0] - 28 December 2026
### Added
- Optional setting "Invoice Immediately on Order Placement" (disabled by default) to invoice free orders right after checkout, including multishipping orders, instead of waiting for the cron job
- Console command `bin/magento yireo:auto-invoice:run` (optionally with `--order=<increment ID>`) to invoice free orders on demand, which reports the number of invoiced, skipped and failed orders

### Changed
- The invoicing logic is shared between the cron job, order placement and the command via `Model\OrderInvoicer` and `Model\AutoInvoiceRunner`; `Cron\AutoInvoice` keeps its name but now only takes `AutoInvoiceRunner` in its constructor, and `Cron\AutoInvoice::LOCK_NAME` moved to `Model\AutoInvoiceRunner::LOCK_NAME`
- The configured free order status is now also checked for every single order, not only when searching for orders

### Fixed
- Configuration values are now always read with the store scope, so the settings are respected per store
- The cron job, order placement and the command can no longer create a second invoice for the same order when they run at the same time

## [2.0.0] - 25 November 2026
### Added
- Admin ACL resource for the module configuration section
- README documenting the configuration and the rules for which orders get invoiced

### Changed
- BREAKING: automatic invoicing now has its own setting (Stores > Configuration > Yireo > Yireo Auto Invoice Zero Subtotal Orders > Enabled), disabled by default, instead of following the "Automatically Invoice All Items" option of the Zero Subtotal Checkout payment method; enable it again after upgrading
- The cron job now runs every 5 minutes instead of every minute

### Fixed
- Orders with a zero subtotal but a non-zero grand total (for instance shipping costs), or paid with another method than the free payment method, were invoiced as paid offline; now only free payment orders with a zero grand total are invoiced
- Held, already invoiced or otherwise non-invoiceable orders are no longer invoiced
- The enable setting is now respected per store
- A single failing order no longer stops the remaining orders from being invoiced, and results are logged
- Large numbers of orders are processed in pages and concurrent cron runs are prevented by a lock
- Orders with a missing grand total are no longer treated as zero-total orders
- Missing composer dependencies (Magento_Backend, Magento_Config, Magento_Store, psr/log) are now declared
