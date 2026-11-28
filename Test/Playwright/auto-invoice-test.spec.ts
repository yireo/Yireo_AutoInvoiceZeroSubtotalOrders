import {test, LUMA_THEME} from './lib/auto-invoice';
import {defineAutoInvoiceTests} from './lib/auto-invoice-tests';

test.use({trace: 'off', video: 'off', screenshot: 'off'});

test.describe('Auto invoice zero subtotal orders (Luma)', function () {
    defineAutoInvoiceTests(LUMA_THEME);
});
