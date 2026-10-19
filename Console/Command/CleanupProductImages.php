<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Console\Command;

class CleanupProductImages extends \Symfony\Component\Console\Command\Command
{
    protected const string COMMAND_NAME = 'cs:product-images:cleanup';
    protected const string OPTION_DRY_RUN = 'dry-run';
    protected const int BYTES_IN_MEGABYTE = 1048576;

    public function __construct(
        protected \MageSuite\ImageCleaner\Service\ProductImageCleanerFactory $productImageCleanerFactory
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName(self::COMMAND_NAME);
        $this->setDescription('Remove product images that are no longer referenced by any product, together with their related files');
        $this->addOption(self::OPTION_DRY_RUN, null, \Symfony\Component\Console\Input\InputOption::VALUE_NONE, 'Only list the files that would be deleted');
    }

    protected function execute(\Symfony\Component\Console\Input\InputInterface $input, \Symfony\Component\Console\Output\OutputInterface $output): int
    {
        $isDryRun = (bool) $input->getOption(self::OPTION_DRY_RUN);
        $action = $isDryRun ? __('Would delete') : __('Deleted');
        $fileCallback = fn (string $file, int $size): mixed => $output->writeln(sprintf('%s %s', $action, $file));

        $cleanupResult = $this->productImageCleanerFactory->create()->cleanup($isDryRun, $fileCallback);
        $freedMegabytes = number_format($cleanupResult->getFreedBytes() / self::BYTES_IN_MEGABYTE, 2);
        $summary = __('%1 %2 unused product images, %3 files in total, %4 MB.', $action, $cleanupResult->getImageCount(), $cleanupResult->getFileCount(), $freedMegabytes);
        $output->writeln(sprintf('<info>%s</info>', $summary));

        if ($cleanupResult->getFailedCount() === 0) {
            return \Magento\Framework\Console\Cli::RETURN_SUCCESS;
        }

        $output->writeln(sprintf('<error>%s</error>', __('%1 files could not be deleted, see the exception log.', $cleanupResult->getFailedCount())));

        return \Magento\Framework\Console\Cli::RETURN_FAILURE;
    }
}
