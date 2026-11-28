<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Test\Integration\Cron;

use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Sales\Api\OrderItemRepositoryInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Item as OrderItem;
use Magento\Sales\Model\Order\Payment;
use Magento\Sales\Model\OrderFactory;
use Magento\Sales\Model\ResourceModel\Order\Invoice\Collection as InvoiceCollection;
use Magento\Sales\Model\Service\InvoiceService;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Yireo\AutoInvoiceZeroSubtotalOrders\Config\Config;
use Yireo\AutoInvoiceZeroSubtotalOrders\Cron\AutoInvoice;

/**
 * @magentoAppArea crontab
 * @magentoDbIsolation enabled
 */
class AutoInvoiceTest extends TestCase
{
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testInvoicesFreeOrderWithZeroGrandTotal(): void
    {
        $orderId = $this->createOrder('900000001', 'free', 0.0, 0.0);

        $this->getCron()->execute();

        $order = $this->loadOrder($orderId);
        $this->assertSame(1, $order->getInvoiceCollection()->getSize());
        $this->assertSame(Order::STATE_PROCESSING, $order->getState());
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testDoesNotInvoiceZeroSubtotalOrderWithPaidShipping(): void
    {
        $orderId = $this->createOrder('900000002', 'checkmo', 0.0, 5.0);

        $this->getCron()->execute();

        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testDoesNotInvoiceFreeMethodOrderWithNonZeroGrandTotal(): void
    {
        $orderId = $this->createOrder('900000003', 'free', 0.0, 5.0);

        $this->getCron()->execute();

        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testDoesNotInvoiceZeroTotalOrderWithOtherPaymentMethod(): void
    {
        $orderId = $this->createOrder('900000004', 'checkmo', 0.0, 0.0);

        $this->getCron()->execute();

        $this->assertNotInvoiced($orderId);
    }

    public function testDoesNothingWhenDisabledByDefault(): void
    {
        $orderId = $this->createOrder('900000005', 'free', 0.0, 0.0);

        $this->getCron()->execute();

        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testDoesNotInvoiceOrderOnHold(): void
    {
        $orderId = $this->createOrder('900000006', 'free', 0.0, 0.0);
        $order = $this->loadOrder($orderId);
        $order->hold();
        $this->objectManager->get(OrderRepositoryInterface::class)->save($order);

        $this->getCron()->execute();

        $order = $this->loadOrder($orderId);
        $this->assertSame(0, $order->getInvoiceCollection()->getSize());
        $this->assertSame(Order::STATE_HOLDED, $order->getState());
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testDoesNotInvoiceOrderThatCanNotBeInvoiced(): void
    {
        $orderId = $this->createOrder('900000013', 'free', 0.0, 0.0);
        $orderItemRepository = $this->objectManager->get(OrderItemRepositoryInterface::class);
        foreach ($this->loadOrder($orderId)->getAllItems() as $item) {
            $item->setQtyInvoiced($item->getQtyOrdered());
            $orderItemRepository->save($item);
        }

        $this->getCron()->execute();

        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoDataFixture Magento/Store/_files/second_store.php
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testOnlyInvoicesOrdersOfEnabledStores(): void
    {
        $secondStoreId = (int)$this->objectManager->get(StoreManagerInterface::class)
            ->getStore('fixture_second_store')->getId();
        $enabledOrderId = $this->createOrder('900000007', 'free', 0.0, 0.0);
        $disabledOrderId = $this->createOrder('900000008', 'free', 0.0, 0.0, $secondStoreId);

        $this->getCron()->execute();

        $this->assertSame(1, $this->loadOrder($enabledOrderId)->getInvoiceCollection()->getSize());
        $this->assertNotInvoiced($disabledOrderId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testSecondRunDoesNotCreateDuplicateInvoice(): void
    {
        $orderId = $this->createOrder('900000009', 'free', 0.0, 0.0);

        $this->getCron()->execute();
        $this->getCron()->execute();

        $this->assertSame(1, $this->loadOrder($orderId)->getInvoiceCollection()->getSize());
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testDoesNothingWhenLockIsAlreadyTaken(): void
    {
        $orderId = $this->createOrder('900000010', 'free', 0.0, 0.0);
        $lockManager = $this->createMock(LockManagerInterface::class);
        $lockManager->method('lock')->willReturn(false);
        $lockManager->expects($this->never())->method('unlock');

        $this->getCron(['lockManager' => $lockManager])->execute();

        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testFailingOrderDoesNotBlockOtherOrders(): void
    {
        $failingOrderId = $this->createOrder('900000011', 'free', 0.0, 0.0);
        $otherOrderId = $this->createOrder('900000012', 'free', 0.0, 0.0);

        $realInvoiceService = $this->objectManager->get(InvoiceService::class);
        $invoiceService = $this->createMock(InvoiceService::class);
        $invoiceService->method('prepareInvoice')->willReturnCallback(
            function (Order $order) use ($realInvoiceService) {
                if ($order->getIncrementId() === '900000011') {
                    throw new RuntimeException('Broken order');
                }

                return $realInvoiceService->prepareInvoice($order);
            }
        );

        $this->getCron(['invoiceService' => $invoiceService])->execute();

        $this->assertNotInvoiced($failingOrderId);
        $this->assertSame(1, $this->loadOrder($otherOrderId)->getInvoiceCollection()->getSize());
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testCreatedInvoiceIsPaidAndCommentedWithoutNotifyingCustomer(): void
    {
        $orderId = $this->createOrder('900000014', 'free', 0.0, 0.0);

        $this->getCron()->execute();

        $order = $this->loadOrder($orderId);
        $invoice = $order->getInvoiceCollection()->getFirstItem();
        $this->assertSame(Invoice::STATE_PAID, (int)$invoice->getState());
        $this->assertEquals(1, $order->getAllItems()[0]->getQtyInvoiced());

        $comments = [];
        foreach ($order->getStatusHistoryCollection() as $history) {
            $comments[(string)$history->getComment()] = (bool)$history->getIsCustomerNotified();
        }

        $this->assertArrayHasKey('Automatically invoiced', $comments);
        $this->assertFalse($comments['Automatically invoiced']);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testDoesNotInvoiceCanceledOrder(): void
    {
        $orderId = $this->createOrder('900000015', 'free', 0.0, 0.0);
        $order = $this->loadOrder($orderId);
        $order->setState(Order::STATE_CANCELED)->setStatus(Order::STATE_CANCELED);
        $this->objectManager->get(OrderRepositoryInterface::class)->save($order);

        $this->getCron()->execute();

        $order = $this->loadOrder($orderId);
        $this->assertSame(0, $order->getInvoiceCollection()->getSize());
        $this->assertSame(Order::STATE_CANCELED, $order->getState());
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testDoesNotInvoiceOrderInPaymentReview(): void
    {
        $orderId = $this->createOrder('900000016', 'free', 0.0, 0.0);
        $order = $this->loadOrder($orderId);
        $order->setState(Order::STATE_PAYMENT_REVIEW)->setStatus(Order::STATE_PAYMENT_REVIEW);
        $this->objectManager->get(OrderRepositoryInterface::class)->save($order);

        $this->getCron()->execute();

        $order = $this->loadOrder($orderId);
        $this->assertSame(0, $order->getInvoiceCollection()->getSize());
        $this->assertSame(Order::STATE_PAYMENT_REVIEW, $order->getState());
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     * @magentoConfigFixture current_store payment/free/order_status yireo_free_pending
     */
    public function testOnlyInvoicesOrdersWithConfiguredFreeOrderStatus(): void
    {
        $otherStatusOrderId = $this->createOrder('900000017', 'free', 0.0, 0.0);
        $configuredStatusOrderId = $this->createOrder('900000018', 'free', 0.0, 0.0, null, 'yireo_free_pending');

        $this->getCron()->execute();

        $this->assertNotInvoiced($otherStatusOrderId);
        $this->assertSame(1, $this->loadOrder($configuredStatusOrderId)->getInvoiceCollection()->getSize());
    }

    public function testSkipsStoreWithoutFreeOrderStatus(): void
    {
        $orderId = $this->createOrder('900000019', 'free', 0.0, 0.0);
        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn(true);
        $config->method('getOrderStatus')->willReturn('');
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->expects($this->never())->method('getList');

        $this->getCron(['config' => $config, 'orderRepository' => $orderRepository])->execute();

        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testDoesNotInvoiceOrderWithMissingGrandTotal(): void
    {
        $orderId = $this->createOrder('900000020', 'free', 0.0, null);

        $this->getCron()->execute();

        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testInvoicesOrdersBeyondTheFirstPage(): void
    {
        $orderIds = [];
        for ($i = 1; $i <= 101; $i++) {
            $orderIds[] = $this->createOrder('9001' . str_pad((string)$i, 5, '0', STR_PAD_LEFT), 'free', 0.0, 0.0);
        }

        $this->getCron()->execute();

        $collection = $this->objectManager->create(InvoiceCollection::class);
        $collection->addFieldToFilter('order_id', ['in' => $orderIds]);
        $this->assertSame(101, $collection->getSize());
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testReleasesLockAfterRun(): void
    {
        $this->createOrder('900000021', 'free', 0.0, 0.0);
        $lockManager = $this->objectManager->get(LockManagerInterface::class);

        $this->getCron(['lockManager' => $lockManager])->execute();

        $this->assertFalse($lockManager->isLocked(AutoInvoice::LOCK_NAME));
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testReleasesLockWhenLoadingOrdersFails(): void
    {
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('getList')->willThrowException(new RuntimeException('Database down'));
        $lockManager = $this->createMock(LockManagerInterface::class);
        $lockManager->method('lock')->with(AutoInvoice::LOCK_NAME, 0)->willReturn(true);
        $lockManager->expects($this->once())->method('unlock')->with(AutoInvoice::LOCK_NAME);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Database down');

        $this->getCron(['orderRepository' => $orderRepository, 'lockManager' => $lockManager])->execute();
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testLogsInvoicedAndFailingOrders(): void
    {
        $this->createOrder('900000022', 'free', 0.0, 0.0);
        $this->createOrder('900000023', 'free', 0.0, 0.0);

        $realInvoiceService = $this->objectManager->get(InvoiceService::class);
        $invoiceService = $this->createMock(InvoiceService::class);
        $invoiceService->method('prepareInvoice')->willReturnCallback(
            function (Order $order) use ($realInvoiceService) {
                if ($order->getIncrementId() === '900000023') {
                    throw new RuntimeException('Broken order');
                }

                return $realInvoiceService->prepareInvoice($order);
            }
        );

        $logs = [];
        $logger = $this->createMock(LoggerInterface::class);
        foreach (['info', 'error'] as $level) {
            $logger->method($level)->willReturnCallback(
                function (string $message, array $context = []) use (&$logs, $level) {
                    $logs[] = [$level, $message, $context['order'] ?? null];
                }
            );
        }

        $this->getCron(['invoiceService' => $invoiceService, 'logger' => $logger])->execute();

        $this->assertContains(['info', 'Automatically invoiced zero total order', '900000022'], $logs);
        $this->assertContains(['error', 'Failed to automatically invoice order: Broken order', '900000023'], $logs);
    }

    private function getCron(array $arguments = []): AutoInvoice
    {
        return $this->objectManager->create(AutoInvoice::class, $arguments);
    }

    private function createOrder(
        string $incrementId,
        string $paymentMethod,
        float $subtotal,
        ?float $grandTotal,
        ?int $storeId = null,
        string $status = 'pending'
    ): int {
        $storeId ??= (int)$this->objectManager->get(StoreManagerInterface::class)->getStore()->getId();

        $payment = $this->objectManager->create(Payment::class);
        $payment->setMethod($paymentMethod);

        $orderItem = $this->objectManager->create(OrderItem::class);
        $orderItem->setQtyOrdered(1)
            ->setBasePrice($subtotal)
            ->setPrice($subtotal)
            ->setRowTotal($subtotal)
            ->setBaseRowTotal($subtotal)
            ->setProductType('simple')
            ->setName('Test product')
            ->setSku('test-product-' . $incrementId)
            ->setStoreId($storeId);

        $order = $this->objectManager->get(OrderFactory::class)->create();
        $order->setIncrementId($incrementId)
            ->setState(Order::STATE_NEW)
            ->setStatus($status)
            ->setSubtotal($subtotal)
            ->setBaseSubtotal($subtotal)
            ->setGrandTotal($grandTotal)
            ->setBaseGrandTotal($grandTotal)
            ->setOrderCurrencyCode('USD')
            ->setBaseCurrencyCode('USD')
            ->setCustomerIsGuest(true)
            ->setCustomerEmail('customer@example.com')
            ->setStoreId($storeId)
            ->addItem($orderItem)
            ->setPayment($payment);

        $this->objectManager->get(OrderRepositoryInterface::class)->save($order);

        return (int)$order->getEntityId();
    }

    private function loadOrder(int $orderId): Order
    {
        $order = $this->objectManager->get(OrderFactory::class)->create();
        $order->load($orderId);

        return $order;
    }

    private function assertNotInvoiced(int $orderId): void
    {
        $order = $this->loadOrder($orderId);
        $this->assertSame(0, $order->getInvoiceCollection()->getSize());
        $this->assertSame(Order::STATE_NEW, $order->getState());
    }
}
