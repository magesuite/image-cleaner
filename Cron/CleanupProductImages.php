<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Cron;

class CleanupProductImages
{
    public function __construct(
        protected \MageSuite\ImageCleaner\Helper\Configuration $configuration,
        protected \MageSuite\ImageCleaner\Service\ProductImageCleaner $productImageCleaner,
        protected \Psr\Log\LoggerInterface $logger,
        protected int $fileLimit = 0
    ) {
    }

    public function execute(): void
    {
        if (!$this->configuration->isCronEnabled()) {
            return;
        }

        $cleanupResult = $this->productImageCleaner->cleanup(false, null, $this->fileLimit);
        $this->logger->info(sprintf('Product image cleanup deleted %d unused product images, %d files in total, %d bytes; %d files could not be deleted.', $cleanupResult->getImageCount(), $cleanupResult->getFileCount(), $cleanupResult->getFreedBytes(), $cleanupResult->getFailedCount()));
    }
}
