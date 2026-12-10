<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Test\Integration;

use Magento\Cron\Model\ConfigInterface as CronConfig;
use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Logger\Monolog;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Yireo\AutoInvoiceZeroSubtotalOrders\Config\Config;
use Yireo\AutoInvoiceZeroSubtotalOrders\Cron\AutoInvoice;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;

class ModuleConfigTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;

    public function testIfModuleIsEnabled(): void
    {
        $this->assertModuleIsEnabled('Yireo_AutoInvoiceZeroSubtotalOrders');
        $this->assertModuleIsRegistered('Yireo_AutoInvoiceZeroSubtotalOrders');
    }

    public function testCronJobIsScheduledEveryFiveMinutes(): void
    {
        $jobs = Bootstrap::getObjectManager()->get(CronConfig::class)->getJobs();
        $job = $jobs['default']['yireo_auto_invoice_zero_subtotal_orders'] ?? null;

        $this->assertIsArray($job, 'Cron job is not registered in the default group');
        $this->assertSame(AutoInvoice::class, $job['instance']);
        $this->assertSame('execute', $job['method']);
        $this->assertSame('*/5 * * * *', $job['schedule']);
    }

    public function testIsDisabledByDefault(): void
    {
        $scopeConfig = Bootstrap::getObjectManager()->get(ScopeConfigInterface::class);

        $this->assertSame('0', (string)$scopeConfig->getValue(Config::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE));
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testAclResourceExists(): void
    {
        $acl = Bootstrap::getObjectManager()->get(AclBuilder::class)->getAcl();

        $this->assertTrue($acl->hasResource('Yireo_AutoInvoiceZeroSubtotalOrders::config'));
    }

    public function testCronUsesOwnLogFile(): void
    {
        $cron = Bootstrap::getObjectManager()->create(AutoInvoice::class);
        $logger = (new ReflectionProperty(AutoInvoice::class, 'logger'))->getValue($cron);

        $this->assertInstanceOf(Monolog::class, $logger);
        $this->assertSame('yireo_auto_invoice_zero_subtotal_orders', $logger->getName());

        $handler = $logger->getHandlers()[0] ?? null;
        $this->assertTrue(is_object($handler) && method_exists($handler, 'getUrl'), 'Logger has no file handler');
        $this->assertStringEndsWith('var/log/yireo_auto_invoice_zero_subtotal_orders.log', (string)$handler->getUrl());
    }
}
