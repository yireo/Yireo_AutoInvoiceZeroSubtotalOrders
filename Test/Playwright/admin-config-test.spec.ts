import {test, expect, configure, setEnabled, adminPath, loginAsAdmin, LUMA_THEME} from './lib/auto-invoice';

const SECTION_URL = () => `/${adminPath()}/admin/system_config/edit/section/yireo_auto_invoice_zero_subtotal_orders/`;
const ENABLED_FIELD = '#yireo_auto_invoice_zero_subtotal_orders_general_enabled';
const PLACEMENT_FIELD = '#yireo_auto_invoice_zero_subtotal_orders_general_invoice_on_placement';

test.use({trace: 'off', video: 'off', screenshot: 'off'});

test.describe('Auto invoice zero subtotal orders configuration', function () {
    test.beforeEach(async function ({page}) {
        await configure(page, LUMA_THEME, false);
        await loginAsAdmin(page);
    });

    test.afterEach(async function ({page}) {
        await setEnabled(page, false);
    });

    test('shows the settings under the Yireo tab', async function ({page}) {
        await page.goto(SECTION_URL());

        await expect(page.locator('.config-nav')).toContainText('Yireo Auto Invoice Zero Subtotal Orders');
        await expect(page.locator(ENABLED_FIELD)).toHaveValue('0');
        await expect(page.locator(ENABLED_FIELD).locator('option')).toHaveText(['Yes', 'No']);
        await expect(page.locator('#row_yireo_auto_invoice_zero_subtotal_orders_general_enabled'))
            .toContainText('No Payment Information Required');
    });

    test('allows enabling the setting per store view', async function ({page}) {
        await page.goto(SECTION_URL() + 'store/1/');

        await expect(page.locator(ENABLED_FIELD)).toBeVisible();
        await expect(page.locator('#yireo_auto_invoice_zero_subtotal_orders_general_enabled_inherit')).toBeChecked();
    });

    test('shows the invoice on placement setting only when the module is enabled', async function ({page}) {
        await page.goto(SECTION_URL());
        await expect(page.locator(PLACEMENT_FIELD)).toBeHidden();

        await configure(page, LUMA_THEME, true);
        await page.goto(SECTION_URL());
        await expect(page.locator(PLACEMENT_FIELD)).toBeVisible();
        await expect(page.locator(PLACEMENT_FIELD)).toHaveValue('0');
    });
});
