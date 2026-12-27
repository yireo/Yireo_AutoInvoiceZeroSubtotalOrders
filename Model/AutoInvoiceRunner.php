<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;
use Yireo\AutoInvoiceZeroSubtotalOrders\Config\Config;

class AutoInvoiceRunner
{
    public const LOCK_NAME = 'yireo_auto_invoice_zero_subtotal_orders';
    private const PAGE_SIZE = 100;

    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder,
        private readonly StoreManagerInterface $storeManager,
        private readonly LockManagerInterface $lockManager,
        private readonly Config $config,
        private readonly OrderInvoicer $orderInvoicer
    ) {
    }

    /**
     * @return array<string, int>|null Counts per result, or null when another run holds the lock
     */
    public function run(): ?array
    {
        if (false === $this->lockManager->lock(self::LOCK_NAME, 0)) {
            return null;
        }

        $result = $this->getEmptyResult();
        try {
            foreach ($this->storeManager->getStores() as $store) {
                $storeId = (int)$store->getId();
                if (false === $this->config->isEnabled($storeId)) {
                    continue;
                }

                $this->processStore($storeId, $result);
            }
        } finally {
            $this->lockManager->unlock(self::LOCK_NAME);
        }

        return $result;
    }

    /**
     * @return array<string, int>
     * @throws NoSuchEntityException
     */
    public function runForOrder(string $incrementId): array
    {
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter(OrderInterface::INCREMENT_ID, $incrementId)
            ->setPageSize(1)
            ->create();
        $orders = array_values($this->orderRepository->getList($searchCriteria)->getItems());
        if (count($orders) === 0) {
            throw new NoSuchEntityException(__('Order "%1" does not exist', $incrementId));
        }

        $result = $this->getEmptyResult();
        $order = $orders[0];
        $outcome = $this->config->isEnabled((int)$order->getStoreId())
            ? $this->orderInvoicer->process($order)
            : OrderInvoicer::RESULT_SKIPPED;
        $result[$outcome]++;

        return $result;
    }

    /**
     * @param array<string, int> $result
     */
    private function processStore(int $storeId, array &$result): void
    {
        $orderStatus = $this->config->getOrderStatus($storeId);
        if ($orderStatus === '') {
            return;
        }

        $lastOrderId = 0;
        do {
            $orders = $this->getOrders($storeId, $orderStatus, $lastOrderId);
            foreach ($orders as $order) {
                $lastOrderId = max($lastOrderId, (int)$order->getEntityId());
                $result[$this->orderInvoicer->process($order)]++;
            }
        } while (count($orders) === self::PAGE_SIZE);
    }

    /**
     * @return OrderInterface[]
     */
    private function getOrders(int $storeId, string $orderStatus, int $lastOrderId): array
    {
        $sortOrder = $this->sortOrderBuilder->setField(OrderInterface::ENTITY_ID)->setAscendingDirection()->create();

        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter(OrderInterface::STORE_ID, $storeId)
            ->addFilter(OrderInterface::STATUS, $orderStatus)
            ->addFilter(OrderInterface::STATE, Order::STATE_NEW)
            ->addFilter(OrderInterface::BASE_GRAND_TOTAL, OrderInvoicer::ZERO_TOTAL_THRESHOLD, 'lteq')
            ->addFilter(OrderInterface::ENTITY_ID, $lastOrderId, 'gt')
            ->addSortOrder($sortOrder)
            ->setPageSize(self::PAGE_SIZE)
            ->create();

        return array_values($this->orderRepository->getList($searchCriteria)->getItems());
    }

    /**
     * @return array<string, int>
     */
    private function getEmptyResult(): array
    {
        return [
            OrderInvoicer::RESULT_INVOICED => 0,
            OrderInvoicer::RESULT_SKIPPED => 0,
            OrderInvoicer::RESULT_FAILED => 0,
        ];
    }
}
