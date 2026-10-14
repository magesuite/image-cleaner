<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Service;

class ProductImageCleaner
{
    protected const int BATCH_SIZE = 1000;

    public function __construct(
        protected \MageSuite\ImageCleaner\Model\ProductImageFileProvider $productImageFileProvider,
        protected \MageSuite\ImageCleaner\Model\ResizedImageFileProvider $resizedImageFileProvider,
        protected \MageSuite\ImageCleaner\Model\ResourceModel\ImageReference $imageReference,
        protected \MageSuite\ImageCleaner\Model\RelatedFileLocator $relatedFileLocator,
        protected \MageSuite\ImageCleaner\Model\FileRemover $fileRemover,
        protected \MageSuite\ImageCleaner\Model\Data\CleanupResultFactory $cleanupResultFactory,
        protected \Magento\Framework\Filesystem $filesystem
    ) {
    }

    public function cleanup(bool $isDryRun, ?callable $fileCallback = null): \MageSuite\ImageCleaner\Model\Data\CleanupResult
    {
        $cleanupResult = $this->cleanupResultFactory->create();
        $removedImagePaths = [];

        foreach ($this->getImageBatches() as $imagePaths) {
            foreach ($this->imageReference->getUnreferencedPaths($imagePaths) as $imagePath) {
                $this->removeImage($imagePath, $isDryRun, $cleanupResult, $fileCallback);
                $removedImagePaths[$imagePath] = true;
            }
        }

        $this->removeResizedImages($removedImagePaths, $isDryRun, $cleanupResult, $fileCallback);

        return $cleanupResult;
    }

    protected function getImageBatches(): \Generator
    {
        $imagePaths = [];

        foreach ($this->productImageFileProvider->getFiles() as $imagePath) {
            $imagePaths[] = $imagePath;

            if (count($imagePaths) === self::BATCH_SIZE) {
                yield $imagePaths;
                $imagePaths = [];
            }
        }

        if ($imagePaths !== []) {
            yield $imagePaths;
        }
    }

    protected function removeImage(string $imagePath, bool $isDryRun, \MageSuite\ImageCleaner\Model\Data\CleanupResult $cleanupResult, ?callable $fileCallback): void
    {
        $cleanupResult->addImage();

        foreach ([$this->getProductImageFile($imagePath), ...$this->relatedFileLocator->getRelatedFiles($imagePath)] as $file) {
            $this->removeFile($file, $isDryRun, $cleanupResult, $fileCallback);
        }
    }

    protected function removeResizedImages(array $removedImagePaths, bool $isDryRun, \MageSuite\ImageCleaner\Model\Data\CleanupResult $cleanupResult, ?callable $fileCallback): void
    {
        $mediaDirectory = $this->filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        foreach ($this->resizedImageFileProvider->getFiles() as $resizedImageFile => $imagePath) {
            if (!isset($removedImagePaths[$imagePath]) && $mediaDirectory->isFile($this->getProductImageFile($imagePath))) {
                continue;
            }

            $this->removeFile($resizedImageFile, $isDryRun, $cleanupResult, $fileCallback);
        }
    }

    protected function removeFile(string $file, bool $isDryRun, \MageSuite\ImageCleaner\Model\Data\CleanupResult $cleanupResult, ?callable $fileCallback): void
    {
        $size = $this->fileRemover->getSize($file);

        if (!$isDryRun && !$this->fileRemover->remove($file)) {
            $cleanupResult->addFailure();

            return;
        }

        $cleanupResult->addFile($size);

        if ($fileCallback !== null) {
            $fileCallback($file, $size);
        }
    }

    protected function getProductImageFile(string $imagePath): string
    {
        return sprintf('%s%s', \MageSuite\ImageCleaner\Model\ProductImageFileProvider::PRODUCT_IMAGE_DIRECTORY, $imagePath);
    }
}
