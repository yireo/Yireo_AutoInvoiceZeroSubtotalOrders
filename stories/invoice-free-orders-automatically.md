%title: Invoice free orders automatically
%status: complete
---

**As a** shop owner,  
**I want to** have orders without anything to pay invoiced automatically,  
**So that** these orders move to processing without manual work in the backend.

## Acceptance Criteria

### when-free-order-has-zero-grand-total

**Given** the module is enabled  
**And** an order is placed with the payment method "No Payment Information Required" and a grand total of zero  
**When** the cron job runs  
**Then** the order gets an invoice that is marked as paid  
**And** the order is in the state `processing`  
**And** the order history contains the comment "Automatically invoiced" without notifying the customer.

Verified by: `AutoInvoiceTest::testInvoicesFreeOrderWithZeroGrandTotal`, `AutoInvoiceTest::testCreatedInvoiceIsPaidAndCommentedWithoutNotifyingCustomer`, Playwright "invoices a free order once the cron job has run" (Luma and Hyvä).

### when-order-has-paid-shipping

**Given** the module is enabled  
**And** an order has a zero subtotal but a grand total above zero because of shipping costs  
**When** the cron job runs  
**Then** the order is not invoiced.

Verified by: `AutoInvoiceTest::testDoesNotInvoiceZeroSubtotalOrderWithPaidShipping`, `AutoInvoiceTest::testDoesNotInvoiceFreeMethodOrderWithNonZeroGrandTotal`, Playwright "does not invoice an order that still needs to be paid".

### when-order-uses-another-payment-method

**Given** the module is enabled  
**And** an order has a grand total of zero but was placed with another payment method than the free payment method  
**When** the cron job runs  
**Then** the order is not invoiced.

Verified by: `AutoInvoiceTest::testDoesNotInvoiceZeroTotalOrderWithOtherPaymentMethod`.

### when-grand-total-is-missing

**Given** the module is enabled  
**And** an order has no grand total at all  
**When** the cron job runs  
**Then** the order is not treated as a zero total order and is not invoiced.

Verified by: `AutoInvoiceTest::testDoesNotInvoiceOrderWithMissingGrandTotal`.

### when-order-status-differs-from-free-order-status

**Given** the module is enabled  
**And** the new order status of the free payment method is configured  
**When** the cron job runs  
**Then** only orders with that status are invoiced  
**And** no orders are invoiced when no status is configured.

Verified by: `AutoInvoiceTest::testOnlyInvoicesOrdersWithConfiguredFreeOrderStatus`, `AutoInvoiceTest::testSkipsStoreWithoutFreeOrderStatus`.

### when-order-can-not-be-invoiced

**Given** the module is enabled  
**And** an order is on hold, canceled, in payment review or already fully invoiced  
**When** the cron job runs  
**Then** the order is not invoiced and keeps its state.

Verified by: `AutoInvoiceTest::testDoesNotInvoiceOrderOnHold`, `testDoesNotInvoiceCanceledOrder`, `testDoesNotInvoiceOrderInPaymentReview`, `testDoesNotInvoiceOrderThatCanNotBeInvoiced`.

### when-cron-runs-twice

**Given** a free order with a zero grand total was invoiced  
**When** the cron job runs again  
**Then** no second invoice is created.

Verified by: `AutoInvoiceTest::testSecondRunDoesNotCreateDuplicateInvoice`.
