<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Service;

class ProductImageCleaner
{
    protected const int BATCH_SIZE = 1000;

    public function __construct(
        protected \MageSuite\ImageCleaner\Model\ProductImageFileProvider $productImageFileProvider,
        protected \MageSuite\ImageCleaner\Model\ResizedImageFileProvider $resizedImageFileProvider,
        protected \MageSuite\ImageCleaner\Model\OptimizedImageFileProvider $optimizedImageFileProvider,
        protected \MageSuite\ImageCleaner\Model\ResourceModel\ImageReference $imageReference,
        protected \MageSuite\ImageCleaner\Model\FileRemover $fileRemover,
        protected \MageSuite\ImageCleaner\Model\Data\CleanupResultFactory $cleanupResultFactory,
        protected \Magento\Framework\Filesystem $filesystem
    ) {
    }

    public function cleanup(bool $isDryRun, ?callable $fileCallback = null, int $fileLimit = 0): \MageSuite\ImageCleaner\Model\Data\CleanupResult
    {
        $cleanupResult = $this->cleanupResultFactory->create(['data' => [
            \MageSuite\ImageCleaner\Model\Data\CleanupResult::IS_DRY_RUN => $isDryRun,
            \MageSuite\ImageCleaner\Model\Data\CleanupResult::FILE_CALLBACK => $fileCallback,
            \MageSuite\ImageCleaner\Model\Data\CleanupResult::FILE_LIMIT => $fileLimit,
        ]]);
        $removedImagePaths = $this->removeUnreferencedImages($cleanupResult);
        $this->removeDerivedFiles($removedImagePaths, $cleanupResult);

        return $cleanupResult;
    }

    protected function removeUnreferencedImages(\MageSuite\ImageCleaner\Model\Data\CleanupResult $cleanupResult): array
    {
        $removedImagePaths = [];

        foreach ($this->getUnreferencedImagePaths() as $imagePath) {
            if ($cleanupResult->isFileLimitReached()) {
                break;
            }

            $cleanupResult->addImage();
            $this->removeFile($this->getProductImageFile($imagePath), $cleanupResult);
            $removedImagePaths[$imagePath] = true;
        }

        return $removedImagePaths;
    }

    protected function getUnreferencedImagePaths(): \Generator
    {
        foreach ($this->getImageBatches() as $imagePaths) {
            yield from $this->imageReference->getUnreferencedPaths($imagePaths);
        }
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

    protected function removeDerivedFiles(array $removedImagePaths, \MageSuite\ImageCleaner\Model\Data\CleanupResult $cleanupResult): void
    {
        foreach ($this->getDerivedFiles() as $derivedFile => $imagePath) {
            if ($cleanupResult->isFileLimitReached()) {
                return;
            }

            if ($this->isImageRemoved($imagePath, $removedImagePaths)) {
                $this->removeFile($derivedFile, $cleanupResult);
            }
        }
    }

    protected function getDerivedFiles(): \Generator
    {
        yield from $this->resizedImageFileProvider->getFiles();
        yield from $this->optimizedImageFileProvider->getFiles();
    }

    protected function isImageRemoved(string $imagePath, array $removedImagePaths): bool
    {
        if (isset($removedImagePaths[$imagePath])) {
            return true;
        }

        $mediaDirectory = $this->filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        return !$mediaDirectory->isFile($this->getProductImageFile($imagePath));
    }

    protected function removeFile(string $file, \MageSuite\ImageCleaner\Model\Data\CleanupResult $cleanupResult): void
    {
        $size = $this->fileRemover->getSize($file);

        if (!$cleanupResult->isDryRun() && !$this->fileRemover->remove($file)) {
            $cleanupResult->addFailure();

            return;
        }

        $cleanupResult->addFile($size);
        $fileCallback = $cleanupResult->getFileCallback();

        if ($fileCallback !== null) {
            $fileCallback($file, $size);
        }
    }

    protected function getProductImageFile(string $imagePath): string
    {
        return sprintf('%s%s', \MageSuite\ImageCleaner\Model\ProductImageFileProvider::PRODUCT_IMAGE_DIRECTORY, $imagePath);
    }
}
