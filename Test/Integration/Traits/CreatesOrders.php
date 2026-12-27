<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Test\Integration\Traits;

use Magento\Framework\ObjectManagerInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item as OrderItem;
use Magento\Sales\Model\Order\Payment;
use Magento\Sales\Model\OrderFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * @property ObjectManagerInterface $objectManager
 */
trait CreatesOrders
{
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
