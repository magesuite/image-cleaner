<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Model\Data;

class CleanupResult extends \Magento\Framework\DataObject
{
    public const string IMAGE_COUNT = 'image_count';
    public const string FILE_COUNT = 'file_count';
    public const string FREED_BYTES = 'freed_bytes';
    public const string FAILED_COUNT = 'failed_count';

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
