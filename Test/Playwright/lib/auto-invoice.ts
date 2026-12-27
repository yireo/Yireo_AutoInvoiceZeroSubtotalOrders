import {test, expect, Browser, Page} from '@playwright/test';
import {spawnSync} from 'child_process';

export {test, expect};

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const ENABLED_PATH = 'yireo_auto_invoice_zero_subtotal_orders/general/enabled';
export const INVOICE_ON_PLACEMENT_PATH = 'yireo_auto_invoice_zero_subtotal_orders/general/invoice_on_placement';

export const FREE_PRODUCT = {sku: 'autoinvoice-free-product', name: 'AutoInvoice Free Product', price: 0, tax_class_id: 0};
export const PAID_PRODUCT = {sku: 'autoinvoice-paid-product', name: 'AutoInvoice Paid Product', price: 10, tax_class_id: 0};

export const ADMIN_USER = {
    username: 'autoinvoice_admin',
    password: process.env.AUTOINVOICE_ADMIN_PASSWORD || 'P@ssw0rd1234x',
    email: 'autoinvoice_admin@example.com',
    firstname: 'Auto',
    lastname: 'Invoice',
    resources: [
        'Magento_Backend::admin',
        'Magento_Sales::sales',
        'Magento_Sales::sales_operation',
        'Magento_Sales::sales_order',
        'Magento_Sales::actions',
        'Magento_Sales::actions_view',
        'Magento_Backend::stores',
        'Magento_Backend::stores_settings',
        'Magento_Config::config',
        'Yireo_AutoInvoiceZeroSubtotalOrders::config',
    ],
};

const address = {
    firstname: 'John',
    lastname: 'Doe',
    street: ['Main Street 1'],
    city: 'Amsterdam',
    postcode: '1000AA',
    country_id: 'NL',
    telephone: '0123456789',
    email: 'john.doe@example.com',
};

export type PlacedOrder = {
    entityId: string;
    incrementId: string;
};

export type OrderType = 'free' | 'paid';

const ORDER_TYPES: Record<OrderType, {sku: string, carrier: string, method: string, payment: string}> = {
    free: {sku: FREE_PRODUCT.sku, carrier: 'freeshipping', method: 'freeshipping', payment: 'free'},
    paid: {sku: PAID_PRODUCT.sku, carrier: 'flatrate', method: 'flatrate', payment: 'checkmo'},
};

export const adminPath = (): string =>
    (process.env.ADMIN_PATH ?? process.env.MAGENTO_BACKEND_FRONTNAME ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

async function postConfigure(page: Page, payload: Record<string, any>) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + process.env.TEST_TOKEN, {
        form: {config: JSON.stringify(payload)},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();
    return data.result ?? {};
}

export async function configure(page: Page, theme: string, enabled: boolean = true, invoiceOnPlacement: boolean = false) {
    const config = {
        'carriers/freeshipping/active': 1,
        'carriers/freeshipping/free_shipping_subtotal': 0,
        'carriers/flatrate/active': 1,
        'carriers/flatrate/type': 'O',
        'carriers/flatrate/price': 5,
        'payment/free/active': 1,
        'payment/free/order_status': 'pending',
        'payment/checkmo/active': 1,
        'admin/security/use_form_key': 0,
        [ENABLED_PATH]: enabled ? 1 : 0,
        [INVOICE_ON_PLACEMENT_PATH]: invoiceOnPlacement ? 1 : 0,
    };

    const result = await postConfigure(page, {theme, product: FREE_PRODUCT, adminUser: ADMIN_USER, config});
    expect(result.product?.errors ?? [], 'Free product could not be created').toEqual([]);

    const themeErrors: string[] = result.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);

    const paidResult = await postConfigure(page, {product: PAID_PRODUCT});
    expect(paidResult.product?.errors ?? [], 'Paid product could not be created').toEqual([]);
}

export async function setEnabled(page: Page, enabled: boolean) {
    await postConfigure(page, {config: {[ENABLED_PATH]: enabled ? 1 : 0, [INVOICE_ON_PLACEMENT_PATH]: 0}});
}

async function rest(page: Page, path: string, data?: Record<string, any>) {
    const response = await page.request.post('/rest/default/V1/' + path, {data: data ?? {}});
    const body = await response.text();
    expect(response.ok(), `REST ${path} failed: ${body.slice(0, 500)}`).toBeTruthy();

    return JSON.parse(body);
}

/**
 * Place a guest order through the REST API, and read its increment ID from the regular success page,
 * because QuoteManagement::placeOrder() stores the order in the checkout session
 */
async function placeGuestOrder(page: Page, type: OrderType): Promise<PlacedOrder> {
    const orderType = ORDER_TYPES[type];
    await page.goto('/');

    const cartId = await rest(page, 'guest-carts');
    await rest(page, `guest-carts/${cartId}/items`, {
        cartItem: {sku: orderType.sku, qty: 1, quote_id: cartId},
    });
    await rest(page, `guest-carts/${cartId}/shipping-information`, {
        addressInformation: {
            shipping_address: address,
            billing_address: address,
            shipping_carrier_code: orderType.carrier,
            shipping_method_code: orderType.method,
        },
    });
    const entityId = await rest(page, `guest-carts/${cartId}/payment-information`, {
        email: address.email,
        paymentMethod: {method: orderType.payment},
        billingAddress: address,
    });

    await page.goto('/checkout/onepage/success/');
    const incrementId = (await page.locator('.checkout-success').innerText()).match(/[A-Za-z0-9-]*\d{6,}/)?.[0];
    expect(incrementId, 'Increment ID on the regular success page').toBeTruthy();

    return {entityId: String(entityId), incrementId: incrementId!};
}

/**
 * Place an order with a fresh browser context, so that the session of the test itself stays clean
 */
export async function placeOrder(browser: Browser, type: OrderType): Promise<PlacedOrder> {
    const context = await browser.newContext({baseURL: process.env.TEST_URL, ignoreHTTPSErrors: true});
    const page = await context.newPage();

    try {
        return await placeGuestOrder(page, type);
    } finally {
        await context.close();
    }
}

/**
 * Run the cron job right away, instead of waiting for the cron schedule: Through `docker exec` when PHP lives
 * in another container (PHP_CONTAINER, GitHub Actions), otherwise directly (Hersir)
 */
export function runAutoInvoiceCron() {
    const magentoRoot = process.env.MAGENTO_ROOT || '/tmp/magento';
    const phpContainer = (process.env.PHP_CONTAINER ?? '').trim();
    const code = [
        `require '${magentoRoot}/app/bootstrap.php';`,
        '$objectManager = \\Magento\\Framework\\App\\Bootstrap::create(BP, $_SERVER)->getObjectManager();',
        '$objectManager->get(\\Magento\\Framework\\App\\State::class)->setAreaCode("crontab");',
        '$objectManager->get(\\Yireo\\AutoInvoiceZeroSubtotalOrders\\Cron\\AutoInvoice::class)->execute();',
        'echo "AUTOINVOICE_DONE";',
    ].join(' ');
    const phpArgs = ['-d', 'memory_limit=-1', '-r', code];

    const result = phpContainer
        ? spawnSync('docker', ['exec', '-u', 'root', '-w', magentoRoot, phpContainer, 'php', ...phpArgs], {encoding: 'utf8', timeout: 120_000})
        : spawnSync('php', phpArgs, {encoding: 'utf8', cwd: magentoRoot, timeout: 120_000});

    test.skip(!!result.error && (result.error as NodeJS.ErrnoException).code === 'ENOENT', 'No PHP available to run the cron job');
    const output = (result.stdout ?? '') + (result.stderr ?? '');
    expect(result.status, output).toBe(0);
    expect(output, 'Cron job did not finish').toContain('AUTOINVOICE_DONE');
}

export async function lookupGuestOrder(page: Page, incrementId: string) {
    await page.goto('/sales/guest/form/');
    const form = page.locator('form:has([name="oar_order_id"])');
    await form.locator('[name="oar_order_id"]').fill(incrementId);
    await form.locator('[name="oar_billing_lastname"]').fill(address.lastname);
    await form.locator('[name="oar_type"]').selectOption('email');
    await form.locator('[name="oar_email"]').fill(address.email);
    await form.locator('button[type="submit"]').click();
    await expect(page.locator('body')).toContainText(incrementId);
}

export async function loginAsAdmin(page: Page) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(ADMIN_USER.username);
    await page.locator('#login').fill(ADMIN_USER.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), 'Admin login failed').toHaveCount(0);
}

export async function openOrderInAdmin(page: Page, order: PlacedOrder) {
    await loginAsAdmin(page);
    await page.goto(`/${adminPath()}/sales/order/view/order_id/${order.entityId}/`);
    await expect(page.locator('.page-title')).toContainText(order.incrementId);
}
