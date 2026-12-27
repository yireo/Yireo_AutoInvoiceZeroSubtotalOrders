<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Yireo\AutoInvoiceZeroSubtotalOrders\Config\Config;
use Yireo\AutoInvoiceZeroSubtotalOrders\Model\OrderInvoicer;

class InvoiceOnPlacement implements ObserverInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly OrderInvoicer $orderInvoicer,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $orders = (array)($event->getData('orders') ?? []);
        if ($event->getData('order') !== null) {
            $orders[] = $event->getData('order');
        }

        foreach ($orders as $order) {
            if (!$order instanceof OrderInterface) {
                continue;
            }

            try {
                $storeId = (int)$order->getStoreId();
                if ($this->config->isEnabled($storeId) && $this->config->isInvoiceOnPlacementEnabled($storeId)) {
                    $this->orderInvoicer->process($order);
                }
            } catch (Throwable $exception) {
                $this->logger->error('Failed to automatically invoice order: ' . $exception->getMessage(), [
                    'order' => $order->getIncrementId(),
                    'exception' => $exception,
                ]);
            }
        }
    }
}
