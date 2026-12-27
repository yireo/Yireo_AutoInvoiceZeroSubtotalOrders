<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Test\Unit\Console\Command;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\AutoInvoiceZeroSubtotalOrders\Console\Command\AutoInvoiceCommand;
use Yireo\AutoInvoiceZeroSubtotalOrders\Model\AutoInvoiceRunner;

class AutoInvoiceCommandTest extends TestCase
{
    public function testRunsAllOrdersAndPrintsCounts(): void
    {
        $runner = $this->createMock(AutoInvoiceRunner::class);
        $runner->expects($this->once())->method('run')->willReturn(['invoiced' => 2, 'skipped' => 1, 'failed' => 0]);
        $runner->expects($this->never())->method('runForOrder');

        $tester = $this->createTester($runner);

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('Invoiced: 2, skipped: 1, failed: 0', $tester->getDisplay());
    }

    public function testRunsSingleOrder(): void
    {
        $runner = $this->createMock(AutoInvoiceRunner::class);
        $runner->expects($this->once())
            ->method('runForOrder')
            ->with('100000005')
            ->willReturn(['invoiced' => 1, 'skipped' => 0, 'failed' => 0]);
        $runner->expects($this->never())->method('run');

        $tester = $this->createTester($runner);

        $this->assertSame(Command::SUCCESS, $tester->execute(['--order' => '100000005']));
        $this->assertStringContainsString('Invoiced: 1', $tester->getDisplay());
    }

    public function testFailsWhenOrderDoesNotExist(): void
    {
        $runner = $this->createMock(AutoInvoiceRunner::class);
        $runner->method('runForOrder')->willThrowException(new NoSuchEntityException(__('Order "1" does not exist')));

        $tester = $this->createTester($runner);

        $this->assertSame(Command::FAILURE, $tester->execute(['--order' => '1']));
        $this->assertStringContainsString('does not exist', $tester->getDisplay());
    }

    public function testFailsWhenAnotherRunHoldsTheLock(): void
    {
        $runner = $this->createMock(AutoInvoiceRunner::class);
        $runner->method('run')->willReturn(null);

        $tester = $this->createTester($runner);

        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertStringContainsString('already in progress', $tester->getDisplay());
    }

    public function testFailsWhenAnOrderFailed(): void
    {
        $runner = $this->createMock(AutoInvoiceRunner::class);
        $runner->method('run')->willReturn(['invoiced' => 1, 'skipped' => 0, 'failed' => 1]);

        $this->assertSame(Command::FAILURE, $this->createTester($runner)->execute([]));
    }

    private function createTester(AutoInvoiceRunner $runner): CommandTester
    {
        $state = $this->createMock(State::class);
        $state->method('emulateAreaCode')->willReturnCallback(
            fn(string $areaCode, callable $callback) => $callback()
        );

        return new CommandTester(new AutoInvoiceCommand($state, $runner));
    }
}
