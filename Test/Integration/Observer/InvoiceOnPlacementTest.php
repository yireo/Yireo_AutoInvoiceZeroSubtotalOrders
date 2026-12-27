<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Test\Integration\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\ObjectManagerInterface;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yireo\AutoInvoiceZeroSubtotalOrders\Cron\AutoInvoice;
use Yireo\AutoInvoiceZeroSubtotalOrders\Model\OrderInvoicer;
use Yireo\AutoInvoiceZeroSubtotalOrders\Observer\InvoiceOnPlacement;
use Yireo\AutoInvoiceZeroSubtotalOrders\Test\Integration\Traits\CreatesOrders;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 */
class InvoiceOnPlacementTest extends TestCase
{
    use CreatesOrders;

    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/invoice_on_placement 1
     */
    public function testInvoicesFreeOrderRightAfterPlacement(): void
    {
        $orderId = $this->createOrder('900100001', 'free', 0.0, 0.0);

        $this->dispatchCheckoutSubmitAllAfter($orderId);

        $order = $this->loadOrder($orderId);
        $this->assertSame(1, $order->getInvoiceCollection()->getSize());
        $this->assertSame(Order::STATE_PROCESSING, $order->getState());
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testDoesNothingWhenInvoicingOnPlacementIsDisabledByDefault(): void
    {
        $orderId = $this->createOrder('900100002', 'free', 0.0, 0.0);

        $this->dispatchCheckoutSubmitAllAfter($orderId);

        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/invoice_on_placement 1
     */
    public function testDoesNothingWhenModuleIsDisabled(): void
    {
        $orderId = $this->createOrder('900100003', 'free', 0.0, 0.0);

        $this->dispatchCheckoutSubmitAllAfter($orderId);

        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/invoice_on_placement 1
     */
    public function testDoesNotInvoiceOrderThatStillNeedsPayment(): void
    {
        $orderId = $this->createOrder('900100004', 'free', 0.0, 5.0);

        $this->dispatchCheckoutSubmitAllAfter($orderId);

        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/invoice_on_placement 1
     */
    public function testCronDoesNotCreateSecondInvoiceAfterInstantInvoicing(): void
    {
        $orderId = $this->createOrder('900100005', 'free', 0.0, 0.0);

        $this->dispatchCheckoutSubmitAllAfter($orderId);
        $this->objectManager->create(AutoInvoice::class)->execute();

        $this->assertSame(1, $this->loadOrder($orderId)->getInvoiceCollection()->getSize());
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/invoice_on_placement 1
     */
    public function testFailingInvoiceDoesNotBreakOrderPlacementAndCronPicksItUpLater(): void
    {
        $orderId = $this->createOrder('900100006', 'free', 0.0, 0.0);
        $invoicer = $this->createMock(OrderInvoicer::class);
        $invoicer->method('process')->willThrowException(new RuntimeException('Broken'));
        $observer = $this->objectManager->create(InvoiceOnPlacement::class, ['orderInvoicer' => $invoicer]);

        $observer->execute(new Observer(['event' => new Event(['order' => $this->loadOrder($orderId)])]));

        $this->assertNotInvoiced($orderId);

        $this->objectManager->create(AutoInvoice::class)->execute();

        $this->assertSame(1, $this->loadOrder($orderId)->getInvoiceCollection()->getSize());
    }

    private function dispatchCheckoutSubmitAllAfter(int $orderId): void
    {
        $this->objectManager->create(InvoiceOnPlacement::class)->execute(
            new Observer(['event' => new Event(['order' => $this->loadOrder($orderId)])])
        );
    }
}
