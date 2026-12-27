import {
    test,
    expect,
    configure,
    setEnabled,
    placeOrder,
    runAutoInvoiceCron,
    lookupGuestOrder,
    openOrderInAdmin,
} from './auto-invoice';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineAutoInvoiceTests(theme: string) {
    test.describe.configure({mode: 'serial'});

    test.afterAll(async function ({browser}) {
        const page = await browser.newPage({baseURL: process.env.TEST_URL, ignoreHTTPSErrors: true});
        await setEnabled(page, false);
        await page.close();
    });

    test('invoices a free order once the cron job has run', async function ({page, browser}) {
        await configure(page, theme, true);
        const order = await placeOrder(browser, 'free');

        await lookupGuestOrder(page, order.incrementId);
        await expect(page.locator('body')).toContainText('Pending');
        await expect(page.locator('a[href*="/sales/guest/invoice/"]')).toHaveCount(0);

        runAutoInvoiceCron();

        await lookupGuestOrder(page, order.incrementId);
        await expect(page.locator('body')).toContainText('Processing');
        await expect(page.locator('a[href*="/sales/guest/invoice/"]').first()).toBeVisible();

        await openOrderInAdmin(page, order);
        await expect(page.locator('#order_status')).toHaveText('Processing');
        await expect(page.locator('#order_history_block')).toContainText('Automatically invoiced');
    });

    test('leaves a free order alone when the module is disabled', async function ({page, browser}) {
        await configure(page, theme, false);
        const order = await placeOrder(browser, 'free');

        runAutoInvoiceCron();

        await lookupGuestOrder(page, order.incrementId);
        await expect(page.locator('body')).toContainText('Pending');
        await expect(page.locator('a[href*="/sales/guest/invoice/"]')).toHaveCount(0);

        await openOrderInAdmin(page, order);
        await expect(page.locator('#order_status')).toHaveText('Pending');
        await expect(page.locator('#order_history_block')).not.toContainText('Automatically invoiced');
    });

    test('does not invoice an order that still needs to be paid', async function ({page, browser}) {
        await configure(page, theme, true);
        const order = await placeOrder(browser, 'paid');

        runAutoInvoiceCron();

        await lookupGuestOrder(page, order.incrementId);
        await expect(page.locator('body')).toContainText('Pending');
        await expect(page.locator('a[href*="/sales/guest/invoice/"]')).toHaveCount(0);

        await openOrderInAdmin(page, order);
        await expect(page.locator('#order_status')).toHaveText('Pending');
    });

    test('invoices a free order right after placement without the cron job', async function ({page, browser}) {
        await configure(page, theme, true, true);
        const order = await placeOrder(browser, 'free');

        await lookupGuestOrder(page, order.incrementId);
        await expect(page.locator('body')).toContainText('Processing');
        await expect(page.locator('a[href*="/sales/guest/invoice/"]').first()).toBeVisible();

        await openOrderInAdmin(page, order);
        await expect(page.locator('#order_status')).toHaveText('Processing');
        await expect(page.locator('#order_history_block')).toContainText('Automatically invoiced');
    });

    test('does not invoice a free order right after placement when the setting is off', async function ({page, browser}) {
        await configure(page, theme, true, false);
        const order = await placeOrder(browser, 'free');

        await lookupGuestOrder(page, order.incrementId);
        await expect(page.locator('body')).toContainText('Pending');
        await expect(page.locator('a[href*="/sales/guest/invoice/"]')).toHaveCount(0);
    });

    test('does not invoice an order that still needs to be paid right after placement', async function ({page, browser}) {
        await configure(page, theme, true, true);
        const order = await placeOrder(browser, 'paid');

        await lookupGuestOrder(page, order.incrementId);
        await expect(page.locator('body')).toContainText('Pending');
        await expect(page.locator('a[href*="/sales/guest/invoice/"]')).toHaveCount(0);
    });
}
