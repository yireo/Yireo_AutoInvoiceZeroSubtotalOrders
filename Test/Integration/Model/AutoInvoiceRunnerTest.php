<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Test\Integration\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\ObjectManagerInterface;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\AutoInvoiceZeroSubtotalOrders\Console\Command\AutoInvoiceCommand;
use Yireo\AutoInvoiceZeroSubtotalOrders\Model\AutoInvoiceRunner;
use Yireo\AutoInvoiceZeroSubtotalOrders\Test\Integration\Traits\CreatesOrders;

/**
 * @magentoAppArea crontab
 * @magentoDbIsolation enabled
 */
class AutoInvoiceRunnerTest extends TestCase
{
    use CreatesOrders;

    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testRunForOrderInvoicesOnlyThatOrder(): void
    {
        $targetId = $this->createOrder('900200001', 'free', 0.0, 0.0);
        $otherId = $this->createOrder('900200002', 'free', 0.0, 0.0);

        $result = $this->objectManager->get(AutoInvoiceRunner::class)->runForOrder('900200001');

        $this->assertSame(['invoiced' => 1, 'skipped' => 0, 'failed' => 0], $result);
        $this->assertSame(Order::STATE_PROCESSING, $this->loadOrder($targetId)->getState());
        $this->assertNotInvoiced($otherId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testRunForOrderSkipsIneligibleOrder(): void
    {
        $orderId = $this->createOrder('900200003', 'free', 0.0, 5.0);

        $result = $this->objectManager->get(AutoInvoiceRunner::class)->runForOrder('900200003');

        $this->assertSame(['invoiced' => 0, 'skipped' => 1, 'failed' => 0], $result);
        $this->assertNotInvoiced($orderId);
    }

    public function testRunForOrderSkipsOrderWhenModuleIsDisabled(): void
    {
        $orderId = $this->createOrder('900200004', 'free', 0.0, 0.0);

        $result = $this->objectManager->get(AutoInvoiceRunner::class)->runForOrder('900200004');

        $this->assertSame(['invoiced' => 0, 'skipped' => 1, 'failed' => 0], $result);
        $this->assertNotInvoiced($orderId);
    }

    public function testRunForOrderThrowsForUnknownOrder(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->objectManager->get(AutoInvoiceRunner::class)->runForOrder('does-not-exist');
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testCommandInvoicesAllEligibleOrders(): void
    {
        $firstId = $this->createOrder('900200005', 'free', 0.0, 0.0);
        $secondId = $this->createOrder('900200006', 'free', 0.0, 0.0);
        $paidId = $this->createOrder('900200007', 'free', 0.0, 5.0);

        $tester = $this->createCommandTester();

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('Invoiced: 2, skipped: 0, failed: 0', $tester->getDisplay());
        $this->assertSame(1, $this->loadOrder($firstId)->getInvoiceCollection()->getSize());
        $this->assertSame(1, $this->loadOrder($secondId)->getInvoiceCollection()->getSize());
        $this->assertNotInvoiced($paidId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testCommandInvoicesSingleOrder(): void
    {
        $targetId = $this->createOrder('900200008', 'free', 0.0, 0.0);
        $otherId = $this->createOrder('900200009', 'free', 0.0, 0.0);

        $tester = $this->createCommandTester();

        $this->assertSame(Command::SUCCESS, $tester->execute(['--order' => '900200008']));
        $this->assertStringContainsString('Invoiced: 1', $tester->getDisplay());
        $this->assertSame(1, $this->loadOrder($targetId)->getInvoiceCollection()->getSize());
        $this->assertNotInvoiced($otherId);
    }

    /**
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testCommandFailsForUnknownOrder(): void
    {
        $tester = $this->createCommandTester();

        $this->assertSame(Command::FAILURE, $tester->execute(['--order' => 'does-not-exist']));
        $this->assertStringContainsString('does not exist', $tester->getDisplay());
    }

    public function testCommandDoesNotInvoiceWhenModuleIsDisabled(): void
    {
        $orderId = $this->createOrder('900200010', 'free', 0.0, 0.0);

        $tester = $this->createCommandTester();

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('Invoiced: 0', $tester->getDisplay());
        $this->assertNotInvoiced($orderId);
    }

    /**
     * @magentoDataFixture Magento/Store/_files/second_store.php
     * @magentoConfigFixture current_store yireo_auto_invoice_zero_subtotal_orders/general/enabled 1
     */
    public function testRunForOrderRespectsStoreScopedSetting(): void
    {
        $secondStoreId = (int)$this->objectManager->get(StoreManagerInterface::class)
            ->getStore('fixture_second_store')->getId();
        $orderId = $this->createOrder('900200011', 'free', 0.0, 0.0, $secondStoreId);

        $result = $this->objectManager->get(AutoInvoiceRunner::class)->runForOrder('900200011');

        $this->assertSame(['invoiced' => 0, 'skipped' => 1, 'failed' => 0], $result);
        $this->assertNotInvoiced($orderId);
    }

    private function createCommandTester(): CommandTester
    {
        return new CommandTester($this->objectManager->create(AutoInvoiceCommand::class));
    }
}
