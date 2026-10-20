<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Model;

class ProductImageFileProvider
{
    public const string PRODUCT_IMAGE_DIRECTORY = 'catalog/product';

    public function __construct(
        protected \Magento\Framework\Filesystem $filesystem,
        protected int $minimumFileAge = 0
    ) {
    }

    public function getFiles(): \Generator
    {
        $mediaDirectory = $this->filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        if (!$mediaDirectory->isDirectory(self::PRODUCT_IMAGE_DIRECTORY)) {
            return;
        }

        $productImageDirectory = rtrim($mediaDirectory->getAbsolutePath(self::PRODUCT_IMAGE_DIRECTORY), '/');
        $latestModificationTime = time() - $this->minimumFileAge;

        foreach ($this->createIterator($productImageDirectory) as $file) {
            if (!$file->isFile() || $file->getMTime() > $latestModificationTime) {
                continue;
            }

            yield substr($file->getPathname(), strlen($productImageDirectory));
        }
    }

    protected function createIterator(string $productImageDirectory): \RecursiveIteratorIterator
    {
        $directoryIterator = new \RecursiveDirectoryIterator($productImageDirectory, \FilesystemIterator::SKIP_DOTS);
        $filterIterator = new \RecursiveCallbackFilterIterator($directoryIterator, fn (\SplFileInfo $file, string $path, \RecursiveDirectoryIterator $iterator): bool => $this->isAccepted($file, $iterator));

        return new \RecursiveIteratorIterator($filterIterator);
    }

    protected function isAccepted(\SplFileInfo $file, \RecursiveDirectoryIterator $iterator): bool
    {
        if (str_starts_with($file->getFilename(), '.')) {
            return false;
        }

        if ($iterator->getSubPath() === '') {
            return $this->isDispersionDirectory($file);
        }

        return $file->isDir() || $file->isFile();
    }

    protected function isDispersionDirectory(\SplFileInfo $file): bool
    {
        return $file->isDir() && mb_strlen($file->getFilename()) === 1;
    }
}
