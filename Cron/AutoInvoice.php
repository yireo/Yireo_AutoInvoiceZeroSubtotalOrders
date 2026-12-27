<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Cron;

use Yireo\AutoInvoiceZeroSubtotalOrders\Model\AutoInvoiceRunner;

class AutoInvoice
{
    public function __construct(
        private readonly AutoInvoiceRunner $autoInvoiceRunner
    ) {
    }

    public function execute(): void
    {
        $this->autoInvoiceRunner->run();
    }
}
