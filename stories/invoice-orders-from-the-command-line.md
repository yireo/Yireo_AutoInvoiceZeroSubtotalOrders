%title: Invoice orders from the command line
%status: complete
---

**As a** developer or shop owner,  
**I want to** run the automatic invoicing from the command line,  
**So that** I can invoice orders on demand, for example after enabling the module or when the cron job is not running.

## Acceptance Criteria

### when-command-runs-without-options

**Given** the module is enabled  
**And** several free orders with a zero grand total exist  
**When** I run `bin/magento yireo:auto-invoice:run`  
**Then** all eligible orders are invoiced  
**And** the command prints the number of invoiced, skipped and failed orders.

Verified by: `AutoInvoiceRunnerTest::testCommandInvoicesAllEligibleOrders`, `AutoInvoiceCommandTest::testRunsAllOrdersAndPrintsCounts`, `ModuleConfigTest::testCommandIsRegistered`.

### when-command-runs-for-one-order

**Given** the module is enabled  
**When** I run `bin/magento yireo:auto-invoice:run --order=<increment ID>`  
**Then** only that order is invoiced when it is eligible.

Verified by: `AutoInvoiceRunnerTest::testCommandInvoicesSingleOrder`, `AutoInvoiceRunnerTest::testRunForOrderInvoicesOnlyThatOrder`, `AutoInvoiceRunnerTest::testRunForOrderSkipsIneligibleOrder`.

### when-order-does-not-exist

**Given** no order exists with the increment ID  
**When** I run the command with `--order`  
**Then** the command reports that the order does not exist and exits with a failure code.

Verified by: `AutoInvoiceRunnerTest::testCommandFailsForUnknownOrder`, `AutoInvoiceRunnerTest::testRunForOrderThrowsForUnknownOrder`.

### when-module-is-disabled

**Given** the module is disabled for the store of an order  
**When** I run the command  
**Then** that order is not invoiced.

Verified by: `AutoInvoiceRunnerTest::testCommandDoesNotInvoiceWhenModuleIsDisabled`, `testRunForOrderSkipsOrderWhenModuleIsDisabled`, `testRunForOrderRespectsStoreScopedSetting`.

### when-cron-job-is-running

**Given** the cron job holds the lock  
**When** I run the command without options  
**Then** the command reports that another run is in progress and exits with a failure code.

Verified by: `AutoInvoiceCommandTest::testFailsWhenAnotherRunHoldsTheLock`.

### when-an-order-fails

**Given** invoicing one order fails  
**When** I run the command  
**Then** the command exits with a failure code.

Verified by: `AutoInvoiceCommandTest::testFailsWhenAnOrderFailed`.
