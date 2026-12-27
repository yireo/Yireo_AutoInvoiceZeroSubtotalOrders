<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Model;

use Magento\Framework\DB\TransactionFactory;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Payment\Model\Method\Free;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\OrderFactory;
use Magento\Sales\Model\ResourceModel\Order as OrderResource;
use Magento\Sales\Model\Service\InvoiceService;
use Psr\Log\LoggerInterface;
use Throwable;
use Yireo\AutoInvoiceZeroSubtotalOrders\Config\Config;

class OrderInvoicer
{
    public const RESULT_INVOICED = 'invoiced';
    public const RESULT_SKIPPED = 'skipped';
    public const RESULT_FAILED = 'failed';
    public const ZERO_TOTAL_THRESHOLD = 0.0001;
    private const LOCK_PREFIX = 'yireo_auto_invoice_zero_subtotal_order_';

    public function __construct(
        private readonly OrderFactory $orderFactory,
        private readonly OrderResource $orderResource,
        private readonly InvoiceService $invoiceService,
        private readonly TransactionFactory $transactionFactory,
        private readonly LockManagerInterface $lockManager,
        private readonly Config $config,
        private readonly LoggerInterface $logger
    ) {
    }

    public function process(OrderInterface $order): string
    {
        $lockName = self::LOCK_PREFIX . $order->getEntityId();
        if (false === $this->lockManager->lock($lockName, 0)) {
            return self::RESULT_SKIPPED;
        }

        try {
            $freshOrder = $this->orderFactory->create();
            $this->orderResource->load($freshOrder, $order->getEntityId());
            if (false === $this->isAllowedToInvoice($freshOrder)) {
                return self::RESULT_SKIPPED;
            }

            $this->invoiceOrder($freshOrder);
            $this->logger->info('Automatically invoiced zero total order', [
                'order' => $freshOrder->getIncrementId(),
                'store_id' => $freshOrder->getStoreId(),
                'base_grand_total' => $freshOrder->getBaseGrandTotal(),
                'payment_method' => $freshOrder->getPayment()?->getMethod(),
            ]);

            return self::RESULT_INVOICED;
        } catch (Throwable $exception) {
            $this->logger->error('Failed to automatically invoice order: ' . $exception->getMessage(), [
                'order' => $order->getIncrementId(),
                'exception' => $exception,
            ]);

            return self::RESULT_FAILED;
        } finally {
            $this->lockManager->unlock($lockName);
        }
    }

    private function isAllowedToInvoice(Order $order): bool
    {
        if (!$order->getEntityId() || $order->getPayment()?->getMethod() !== Free::PAYMENT_METHOD_FREE_CODE) {
            return false;
        }

        $baseGrandTotal = $order->getData(OrderInterface::BASE_GRAND_TOTAL);
        if ($baseGrandTotal === null || abs((float)$baseGrandTotal) > self::ZERO_TOTAL_THRESHOLD) {
            return false;
        }

        $orderStatus = $this->config->getOrderStatus((int)$order->getStoreId());
        if ($orderStatus === '' || $order->getStatus() !== $orderStatus) {
            return false;
        }

        if ($order->getState() !== Order::STATE_NEW) {
            return false;
        }

        return $order->canInvoice();
    }

    private function invoiceOrder(Order $order): void
    {
        $invoice = $this->invoiceService->prepareInvoice($order);
        $invoice->setRequestedCaptureCase(Invoice::CAPTURE_OFFLINE);
        $invoice->register();
        $invoice->getOrder()->setCustomerNoteNotify(false);
        $invoice->getOrder()->setIsInProcess(true);
        $order->addCommentToStatusHistory(__('Automatically invoiced'), false);

        $this->transactionFactory->create()
            ->addObject($invoice)
            ->addObject($invoice->getOrder())
            ->save();
    }
}
