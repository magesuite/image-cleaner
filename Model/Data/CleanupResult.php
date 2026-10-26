<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Model\Data;

class CleanupResult extends \Magento\Framework\DataObject
{
    public const string IMAGE_COUNT = 'image_count';
    public const string FILE_COUNT = 'file_count';
    public const string FREED_BYTES = 'freed_bytes';
    public const string FAILED_COUNT = 'failed_count';
    public const string FILE_LIMIT = 'file_limit';
    public const string IS_DRY_RUN = 'is_dry_run';
    public const string FILE_CALLBACK = 'file_callback';

    public function getImageCount(): int
    {
        return (int) $this->_getData(self::IMAGE_COUNT);
    }

    public function getFileCount(): int
    {
        return (int) $this->_getData(self::FILE_COUNT);
    }

    public function getFreedBytes(): int
    {
        return (int) $this->_getData(self::FREED_BYTES);
    }

    public function getFailedCount(): int
    {
        return (int) $this->_getData(self::FAILED_COUNT);
    }

    public function getFileLimit(): int
    {
        return (int) $this->_getData(self::FILE_LIMIT);
    }

    public function isDryRun(): bool
    {
        return (bool) $this->_getData(self::IS_DRY_RUN);
    }

    public function getFileCallback(): ?callable
    {
        return $this->_getData(self::FILE_CALLBACK);
    }

    public function isFileLimitReached(): bool
    {
        return $this->getFileLimit() > 0 && $this->getFileCount() + $this->getFailedCount() >= $this->getFileLimit();
    }

    public function addImage(): void
    {
        $this->setData(self::IMAGE_COUNT, $this->getImageCount() + 1);
    }

    public function addFile(int $size): void
    {
        $this->setData(self::FILE_COUNT, $this->getFileCount() + 1);
        $this->setData(self::FREED_BYTES, $this->getFreedBytes() + $size);
    }

    public function addFailure(): void
    {
        $this->setData(self::FAILED_COUNT, $this->getFailedCount() + 1);
    }
}
