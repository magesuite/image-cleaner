<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Test\Integration\Service;

class ProductImageCleanerTest extends \PHPUnit\Framework\TestCase
{
    protected const string IMAGE_PATH = '/c/l/cleanup_test_image.png';
    protected const string PRODUCT_IMAGE_FILE = 'catalog/product/c/l/cleanup_test_image.png';
    protected const string PIO_DIRECTORY = 'cleanup_test_pio';
    protected const string PIO_WEBP_FILE = 'cleanup_test_pio/c/l/cleanup_test_image.png_178a21aee528.webp';
    protected const string PIO_LEGACY_FILE = 'cleanup_test_pio/c/l/cleanup_test_image.png_178a21aee528.legacy';
    protected const string PIO_OTHER_IMAGE_FILE = 'cleanup_test_pio/c/l/cleanup_test_image_2.png_178a21aee528.webp';
    protected const string STALE_PIO_FILE = 'cleanup_test_pio/c/l/cleanup_test_missing.png_178a21aee528.webp';
    protected const string KEPT_PIO_FILE = 'cleanup_test_pio/c/l/cleanup_test_kept.png_178a21aee528.webp';
    protected const string THUMBNAIL_DIRECTORY = 'cleanup_test_thumbnail';
    protected const string THUMBNAIL_FILE = 'cleanup_test_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_test_image.png';
    protected const string STALE_THUMBNAIL_FILE = 'cleanup_test_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_test_missing.png';
    protected const string KEPT_IMAGE_FILE = 'catalog/product/c/l/cleanup_test_kept.png';
    protected const string OTHER_IMAGE_FILE = 'catalog/product/c/l/cleanup_test_image_2.png';
    protected const string KEPT_THUMBNAIL_FILE = 'cleanup_test_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_test_kept.png';
    protected const string QUERY_THUMBNAIL_FILE = 'cleanup_test_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_test_image.png?___store=en';
    protected const string KEPT_QUERY_THUMBNAIL_FILE = 'cleanup_test_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_test_kept.png?___store=en';

    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->mediaDirectory = $this->objectManager->get(\Magento\Framework\Filesystem::class)->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        foreach ([self::PRODUCT_IMAGE_FILE, self::PIO_WEBP_FILE, self::PIO_LEGACY_FILE, self::PIO_OTHER_IMAGE_FILE, self::STALE_PIO_FILE, self::KEPT_PIO_FILE, self::THUMBNAIL_FILE, self::STALE_THUMBNAIL_FILE, self::KEPT_IMAGE_FILE, self::OTHER_IMAGE_FILE, self::KEPT_THUMBNAIL_FILE, self::QUERY_THUMBNAIL_FILE, self::KEPT_QUERY_THUMBNAIL_FILE] as $file) {
            $this->mediaDirectory->writeFile($file, 'image');
        }
    }

    protected function tearDown(): void
    {
        $this->mediaDirectory->delete(self::PRODUCT_IMAGE_FILE);
        $this->mediaDirectory->delete(self::KEPT_IMAGE_FILE);
        $this->mediaDirectory->delete(self::OTHER_IMAGE_FILE);
        $this->mediaDirectory->delete(self::PIO_DIRECTORY);
        $this->mediaDirectory->delete(self::THUMBNAIL_DIRECTORY);
    }

    public function testUnreferencedImageIsRemovedWithRelatedFiles(): void
    {
        $removedFiles = [];

        $cleanupResult = $this->createCleaner()->cleanup(false, function (string $file) use (&$removedFiles): void {
            $removedFiles[] = $file;
        });

        $this->assertEqualsCanonicalizing([self::PRODUCT_IMAGE_FILE, self::PIO_WEBP_FILE, self::PIO_LEGACY_FILE, self::STALE_PIO_FILE, self::THUMBNAIL_FILE, self::STALE_THUMBNAIL_FILE, self::QUERY_THUMBNAIL_FILE], $removedFiles);
        $this->assertFalse($this->mediaDirectory->isExist(self::PRODUCT_IMAGE_FILE));
        $this->assertFalse($this->mediaDirectory->isExist(self::PIO_WEBP_FILE));
        $this->assertFalse($this->mediaDirectory->isExist(self::PIO_LEGACY_FILE));
        $this->assertFalse($this->mediaDirectory->isExist(self::STALE_PIO_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::KEPT_PIO_FILE));
        $this->assertFalse($this->mediaDirectory->isExist(self::THUMBNAIL_FILE));
        $this->assertFalse($this->mediaDirectory->isExist(self::STALE_THUMBNAIL_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::KEPT_THUMBNAIL_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::KEPT_QUERY_THUMBNAIL_FILE));
        $this->assertSame(1, $cleanupResult->getImageCount());
        $this->assertSame(7, $cleanupResult->getFileCount());
        $this->assertSame(35, $cleanupResult->getFreedBytes());
    }

    public function testDryRunKeepsFiles(): void
    {
        $cleanupResult = $this->createCleaner()->cleanup(true);

        $this->assertTrue($this->mediaDirectory->isExist(self::PRODUCT_IMAGE_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::PIO_WEBP_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::THUMBNAIL_FILE));
        $this->assertSame(1, $cleanupResult->getImageCount());
        $this->assertSame(7, $cleanupResult->getFileCount());
    }

    public function testFileLimitStopsCleanupAndNextRunRemovesRemainingFiles(): void
    {
        $firstRunResult = $this->createCleaner()->cleanup(false, null, 1);

        $this->assertSame(1, $firstRunResult->getFileCount());
        $this->assertFalse($this->mediaDirectory->isExist(self::PRODUCT_IMAGE_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::PIO_WEBP_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::THUMBNAIL_FILE));

        $secondRunResult = $this->createCleaner([])->cleanup(false);

        $this->assertSame(6, $secondRunResult->getFileCount());
        $this->assertFalse($this->mediaDirectory->isExist(self::PIO_WEBP_FILE));
        $this->assertFalse($this->mediaDirectory->isExist(self::THUMBNAIL_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::KEPT_PIO_FILE));
    }

    protected function createCleaner(array $imagePaths = [self::IMAGE_PATH]): \MageSuite\ImageCleaner\Service\ProductImageCleaner
    {
        $productImageFileProvider = $this->createMock(\MageSuite\ImageCleaner\Model\ProductImageFileProvider::class);
        $productImageFileProvider->method('getFiles')->willReturnCallback(fn (): \Generator => yield from $imagePaths);

        return $this->objectManager->create(\MageSuite\ImageCleaner\Service\ProductImageCleaner::class, [
            'productImageFileProvider' => $productImageFileProvider,
            'resizedImageFileProvider' => $this->objectManager->create(\MageSuite\ImageCleaner\Model\ResizedImageFileProvider::class, ['directories' => [self::THUMBNAIL_DIRECTORY]]),
            'optimizedImageFileProvider' => $this->objectManager->create(\MageSuite\ImageCleaner\Model\OptimizedImageFileProvider::class, ['directories' => [self::PIO_DIRECTORY]]),
        ]);
    }
}
