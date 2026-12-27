# Add a console command to run the automatic invoicing

- Date: 2026-12-27
- Status: Accepted

## Context
Invoicing could only be triggered by the cron job. After enabling the module, or when cron is not running, shop owners had no way to invoice existing free orders on demand.

## Decision
`Console\Command\AutoInvoiceCommand` adds `bin/magento yireo:auto-invoice:run` with an optional `--order=<increment ID>`. It runs inside the `crontab` area, uses the same `Model\AutoInvoiceRunner` as the cron job, respects the per-store enabled setting, prints the number of invoiced, skipped and failed orders and exits with a failure code when an order fails, the order does not exist or another run holds the lock. It is registered in `etc/di.xml` via `Magento\Framework\Console\CommandListInterface`.

## Consequences
- Backward compatibility: none, the command is new.
- Configuration, DI: new entry in the `commands` argument of `CommandListInterface`.
- Behavior: the command and the cron job share the global lock, so they never run in parallel.
