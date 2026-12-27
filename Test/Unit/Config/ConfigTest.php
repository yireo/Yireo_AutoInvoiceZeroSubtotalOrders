<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Test\Unit\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;
use Yireo\AutoInvoiceZeroSubtotalOrders\Config\Config;

class ConfigTest extends TestCase
{
    public function testIsEnabledReadsStoreScopedFlag(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects($this->exactly(2))
            ->method('isSetFlag')
            ->with('yireo_auto_invoice_zero_subtotal_orders/general/enabled', ScopeInterface::SCOPE_STORE, 3)
            ->willReturnOnConsecutiveCalls(true, false);

        $config = new Config($scopeConfig);

        $this->assertTrue($config->isEnabled(3));
        $this->assertFalse($config->isEnabled(3));
    }

    public function testGetOrderStatusReadsFreePaymentOrderStatus(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects($this->once())
            ->method('getValue')
            ->with('payment/free/order_status', ScopeInterface::SCOPE_STORE, 2)
            ->willReturn('pending');

        $this->assertSame('pending', (new Config($scopeConfig))->getOrderStatus(2));
    }

    public function testGetOrderStatusReturnsEmptyStringWhenNotConfigured(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn(null);

        $this->assertSame('', (new Config($scopeConfig))->getOrderStatus(1));
    }

    public function testIsInvoiceOnPlacementEnabledReadsStoreScopedFlag(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects($this->exactly(2))
            ->method('isSetFlag')
            ->with('yireo_auto_invoice_zero_subtotal_orders/general/invoice_on_placement', ScopeInterface::SCOPE_STORE, 4)
            ->willReturnOnConsecutiveCalls(true, false);

        $config = new Config($scopeConfig);

        $this->assertTrue($config->isInvoiceOnPlacementEnabled(4));
        $this->assertFalse($config->isInvoiceOnPlacementEnabled(4));
    }
}
