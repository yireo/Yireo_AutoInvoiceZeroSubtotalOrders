%title: Enable automatic invoicing per store
%status: complete
---

**As a** shop owner,  
**I want to** switch automatic invoicing on or off per store view,  
**So that** I only invoice free orders of the stores where I want this.

## Acceptance Criteria

### when-module-is-not-configured

**Given** the module was just installed or upgraded  
**When** a free order with a zero grand total exists and the cron job runs  
**Then** the order is not invoiced because the setting is disabled by default.

Verified by: `AutoInvoiceTest::testDoesNothingWhenDisabledByDefault`, `ModuleConfigTest::testIsDisabledByDefault`, Playwright "leaves a free order alone when the module is disabled".

### when-setting-is-enabled-for-one-store

**Given** the setting is enabled for one store view and disabled for another  
**When** free orders exist in both store views and the cron job runs  
**Then** only the orders of the enabled store view are invoiced.

Verified by: `AutoInvoiceTest::testOnlyInvoicesOrdersOfEnabledStores`, `ConfigTest::testIsEnabledReadsStoreScopedFlag`.

### when-administrator-opens-the-configuration

**Given** I am an administrator with access to the module configuration  
**When** I open Stores > Configuration > Yireo  
**Then** I see the section "Yireo Auto Invoice Zero Subtotal Orders" with the setting "Enabled"  
**And** I can override the setting per store view.

Verified by: Playwright "shows the settings under the Yireo tab", "allows enabling the setting per store view", `ModuleConfigTest::testAclResourceExists`.
