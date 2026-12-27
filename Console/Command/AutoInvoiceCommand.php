<?php declare(strict_types=1);

namespace Yireo\AutoInvoiceZeroSubtotalOrders\Console\Command;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\NoSuchEntityException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Yireo\AutoInvoiceZeroSubtotalOrders\Model\AutoInvoiceRunner;
use Yireo\AutoInvoiceZeroSubtotalOrders\Model\OrderInvoicer;

class AutoInvoiceCommand extends Command
{
    public const OPTION_ORDER = 'order';

    public function __construct(
        private readonly State $state,
        private readonly AutoInvoiceRunner $autoInvoiceRunner
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('yireo:auto-invoice:run');
        $this->setDescription('Invoice orders with the free payment method and a zero grand total');
        $this->addOption(
            self::OPTION_ORDER,
            null,
            InputOption::VALUE_REQUIRED,
            'Only process the order with this increment ID'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $incrementId = $input->getOption(self::OPTION_ORDER);
        $incrementId = is_string($incrementId) && $incrementId !== '' ? $incrementId : null;

        try {
            $result = $this->state->emulateAreaCode(
                Area::AREA_CRONTAB,
                fn(): ?array => $incrementId === null
                    ? $this->autoInvoiceRunner->run()
                    : $this->autoInvoiceRunner->runForOrder($incrementId)
            );
        } catch (NoSuchEntityException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        if ($result === null) {
            $output->writeln('<error>Another auto-invoice run is already in progress</error>');

            return Command::FAILURE;
        }

        $output->writeln(sprintf(
            'Invoiced: %d, skipped: %d, failed: %d',
            $result[OrderInvoicer::RESULT_INVOICED],
            $result[OrderInvoicer::RESULT_SKIPPED],
            $result[OrderInvoicer::RESULT_FAILED]
        ));

        return $result[OrderInvoicer::RESULT_FAILED] > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
