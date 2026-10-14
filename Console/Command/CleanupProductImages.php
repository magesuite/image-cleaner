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
        $action = $isDryRun ? 'Would delete' : 'Deleted';
        $fileCallback = fn (string $file, int $size): mixed => $output->writeln(sprintf('%s %s', $action, $file));

        $cleanupResult = $this->productImageCleanerFactory->create()->cleanup($isDryRun, $fileCallback);

        $output->writeln(sprintf(
            '<info>%s %d unused product images, %d files in total, %.2f MB.</info>',
            $action,
            $cleanupResult->getImageCount(),
            $cleanupResult->getFileCount(),
            $cleanupResult->getFreedBytes() / self::BYTES_IN_MEGABYTE
        ));

        if ($cleanupResult->getFailedCount() === 0) {
            return \Magento\Framework\Console\Cli::RETURN_SUCCESS;
        }

        $output->writeln(sprintf('<error>%d files could not be deleted, see the exception log.</error>', $cleanupResult->getFailedCount()));

        return \Magento\Framework\Console\Cli::RETURN_FAILURE;
    }
}
