<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Model;

class FileRemover
{
    public function __construct(
        protected \Magento\Framework\Filesystem $filesystem,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function getSize(string $path): int
    {
        try {
            return (int) ($this->getMediaDirectory()->stat($path)['size'] ?? 0);
        } catch (\Magento\Framework\Exception\FileSystemException $exception) {
            $this->logger->warning(sprintf('Product image cleanup could not read the size of "%s": %s', $path, $exception->getMessage()));

            return 0;
        }
    }

    public function remove(string $path): bool
    {
        try {
            return $this->getMediaDirectory()->delete($path);
        } catch (\Magento\Framework\Exception\FileSystemException $exception) {
            $this->logger->error(sprintf('Product image cleanup could not delete "%s": %s', $path, $exception->getMessage()));

            return false;
        }
    }

    protected function getMediaDirectory(): \Magento\Framework\Filesystem\Directory\WriteInterface
    {
        return $this->filesystem->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
    }
}
