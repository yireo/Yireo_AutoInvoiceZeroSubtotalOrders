%title: Invoice free orders on placement
%status: complete
---

**As a** shop owner,  
**I want to** have free orders invoiced right after checkout,  
**So that** customers and fulfilment see the order as processing immediately instead of after the next cron run.

## Acceptance Criteria

### when-setting-is-not-enabled

**Given** the module is enabled  
**And** "Invoice Immediately on Order Placement" is left at its default (No)  
**When** a free order with a zero grand total is placed  
**Then** the order is not invoiced until the cron job runs.

Verified by: `InvoiceOnPlacementTest::testDoesNothingWhenInvoicingOnPlacementIsDisabledByDefault`, `ModuleConfigTest::testInvoiceOnPlacementIsDisabledByDefault`, Playwright "does not invoice a free order right after placement when the setting is off".

### when-free-order-is-placed

**Given** the module is enabled  
**And** "Invoice Immediately on Order Placement" is set to Yes  
**When** a free order with a zero grand total is placed in the checkout  
**Then** the order is invoiced and in the state `processing` without waiting for the cron job.

Verified by: `InvoiceOnPlacementTest::testInvoicesFreeOrderRightAfterPlacement`, Playwright "invoices a free order right after placement without the cron job" (Luma and Hyvä), `ModuleConfigTest::testObserverIsRegisteredAfterCheckoutSubmit`.

### when-order-still-needs-payment

**Given** "Invoice Immediately on Order Placement" is set to Yes  
**When** an order with a grand total above zero is placed  
**Then** the order is not invoiced.

Verified by: `InvoiceOnPlacementTest::testDoesNotInvoiceOrderThatStillNeedsPayment`, Playwright "does not invoice an order that still needs to be paid right after placement".

### when-module-is-disabled

**Given** the module is disabled  
**And** "Invoice Immediately on Order Placement" is set to Yes  
**When** a free order is placed  
**Then** the order is not invoiced.

Verified by: `InvoiceOnPlacementTest::testDoesNothingWhenModuleIsDisabled`, `InvoiceOnPlacementTest` unit tests for the observer.

### when-invoicing-fails-during-placement

**Given** "Invoice Immediately on Order Placement" is set to Yes  
**And** invoicing the order fails  
**When** the order is placed  
**Then** the placement of the order is not interrupted  
**And** the cron job invoices the order later.

Verified by: `InvoiceOnPlacementTest::testFailingInvoiceDoesNotBreakOrderPlacementAndCronPicksItUpLater`, `Test/Unit/Observer/InvoiceOnPlacementTest::testLogsAndSwallowsFailures`.

### when-cron-runs-after-instant-invoicing

**Given** a free order was invoiced right after placement  
**When** the cron job runs  
**Then** no second invoice is created.

Verified by: `InvoiceOnPlacementTest::testCronDoesNotCreateSecondInvoiceAfterInstantInvoicing`.

### when-administrator-opens-the-configuration

**Given** I open the module configuration  
**When** the module is disabled  
**Then** the setting "Invoice Immediately on Order Placement" is hidden  
**And** when the module is enabled, it is shown with the value No.

Verified by: Playwright "shows the invoice on placement setting only when the module is enabled".
