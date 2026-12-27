<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Api\Data\OrderInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Yireo\AutoInvoiceZeroSubtotalOrders\Config\Config;
use Yireo\AutoInvoiceZeroSubtotalOrders\Model\OrderInvoicer;
use Yireo\AutoInvoiceZeroSubtotalOrders\Observer\InvoiceOnPlacement;

class InvoiceOnPlacementTest extends TestCase
{
    public function testProcessesOrderWhenEnabledAndInvoicingOnPlacement(): void
    {
        $order = $this->createOrder(3);
        $invoicer = $this->createMock(OrderInvoicer::class);
        $invoicer->expects($this->once())->method('process')->with($order);

        $this->createObserver($this->createConfig(true, true), $invoicer)
            ->execute($this->createEventObserver(['order' => $order]));
    }

    public function testIgnoresOrderWhenModuleIsDisabled(): void
    {
        $invoicer = $this->createMock(OrderInvoicer::class);
        $invoicer->expects($this->never())->method('process');

        $this->createObserver($this->createConfig(false, true), $invoicer)
            ->execute($this->createEventObserver(['order' => $this->createOrder(3)]));
    }

    public function testIgnoresOrderWhenInvoicingOnPlacementIsDisabled(): void
    {
        $invoicer = $this->createMock(OrderInvoicer::class);
        $invoicer->expects($this->never())->method('process');

        $this->createObserver($this->createConfig(true, false), $invoicer)
            ->execute($this->createEventObserver(['order' => $this->createOrder(3)]));
    }

    public function testProcessesAllOrdersOfMultishippingCheckout(): void
    {
        $orders = [$this->createOrder(3), $this->createOrder(3)];
        $invoicer = $this->createMock(OrderInvoicer::class);
        $invoicer->expects($this->exactly(2))->method('process');

        $this->createObserver($this->createConfig(true, true), $invoicer)
            ->execute($this->createEventObserver(['orders' => $orders]));
    }

    public function testIgnoresEventWithoutOrder(): void
    {
        $invoicer = $this->createMock(OrderInvoicer::class);
        $invoicer->expects($this->never())->method('process');

        $this->createObserver($this->createConfig(true, true), $invoicer)
            ->execute($this->createEventObserver([]));
    }

    public function testLogsAndSwallowsFailures(): void
    {
        $invoicer = $this->createMock(OrderInvoicer::class);
        $invoicer->method('process')->willThrowException(new RuntimeException('Boom'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $this->createObserver($this->createConfig(true, true), $invoicer, $logger)
            ->execute($this->createEventObserver(['order' => $this->createOrder(3)]));
    }

    private function createObserver(
        Config $config,
        OrderInvoicer $invoicer,
        ?LoggerInterface $logger = null
    ): InvoiceOnPlacement {
        return new InvoiceOnPlacement($config, $invoicer, $logger ?? $this->createMock(LoggerInterface::class));
    }

    private function createConfig(bool $enabled, bool $invoiceOnPlacement): Config
    {
        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn($enabled);
        $config->method('isInvoiceOnPlacementEnabled')->willReturn($invoiceOnPlacement);

        return $config;
    }

    private function createOrder(int $storeId): OrderInterface
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getStoreId')->willReturn($storeId);
        $order->method('getIncrementId')->willReturn('100000001');

        return $order;
    }

    private function createEventObserver(array $eventData): Observer
    {
        return new Observer(['event' => new Event($eventData)]);
    }
}
