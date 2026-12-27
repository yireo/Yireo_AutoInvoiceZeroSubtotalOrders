%title: Keep automatic invoicing reliable
%status: complete
---

**As a** shop owner,  
**I want** automatic invoicing to keep running when single orders fail or runs overlap,  
**So that** one broken order never blocks the others and orders are never invoiced twice.

## Acceptance Criteria

### when-one-order-fails

**Given** the module is enabled  
**And** invoicing one order throws an error  
**When** the cron job runs  
**Then** the other orders are still invoiced  
**And** the failure is logged to `var/log/yireo_auto_invoice_zero_subtotal_orders.log`.

Verified by: `AutoInvoiceTest::testFailingOrderDoesNotBlockOtherOrders`, `AutoInvoiceTest::testLogsInvoicedAndFailingOrders`, `ModuleConfigTest::testCronUsesOwnLogFile`.

### when-another-run-is-in-progress

**Given** another run holds the lock  
**When** the cron job starts  
**Then** it does nothing  
**And** the lock is always released after a run, even when loading orders fails.

Verified by: `AutoInvoiceTest::testDoesNothingWhenLockIsAlreadyTaken`, `testReleasesLockAfterRun`, `testReleasesLockWhenLoadingOrdersFails`.

### when-there-are-many-orders

**Given** more free orders exist than fit on one page  
**When** the cron job runs  
**Then** all of them are invoiced.

Verified by: `AutoInvoiceTest::testInvoicesOrdersBeyondTheFirstPage`.

### when-cron-job-is-scheduled

**Given** the module is installed  
**When** the cron configuration is read  
**Then** the job runs every 5 minutes in the default group.

Verified by: `ModuleConfigTest::testCronJobIsScheduledEveryFiveMinutes`.
