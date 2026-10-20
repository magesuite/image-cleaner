<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Test\Integration\Service;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ProductImageCleanerTest extends \PHPUnit\Framework\TestCase
{
    protected const string IMAGE_PATH = '/c/l/cleanup_test_image.png';
    protected const string PRODUCT_IMAGE_FILE = 'catalog/product/c/l/cleanup_test_image.png';
    protected const string PIO_WEBP_FILE = 'pio_cache/c/l/cleanup_test_image.png_178a21aee528.webp';
    protected const string PIO_LEGACY_FILE = 'pio_cache/c/l/cleanup_test_image.png_178a21aee528.legacy';
    protected const string PIO_OTHER_IMAGE_FILE = 'pio_cache/c/l/cleanup_test_image_2.png_178a21aee528.webp';
    protected const string THUMBNAIL_DIRECTORY = 'cleanup_test_thumbnail';
    protected const string THUMBNAIL_FILE = 'cleanup_test_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_test_image.png';
    protected const string STALE_THUMBNAIL_FILE = 'cleanup_test_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_test_missing.png';
    protected const string KEPT_IMAGE_FILE = 'catalog/product/c/l/cleanup_test_kept.png';
    protected const string KEPT_THUMBNAIL_FILE = 'cleanup_test_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_test_kept.png';
    protected const string QUERY_THUMBNAIL_FILE = 'cleanup_test_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_test_image.png?___store=en';
    protected const string KEPT_QUERY_THUMBNAIL_FILE = 'cleanup_test_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_test_kept.png?___store=en';

    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \Magento\TestFramework\Fixture\DataFixtureStorage $fixtures;
    protected \Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->fixtures = $this->objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $this->mediaDirectory = $this->objectManager->get(\Magento\Framework\Filesystem::class)->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        foreach ([self::PRODUCT_IMAGE_FILE, self::PIO_WEBP_FILE, self::PIO_LEGACY_FILE, self::PIO_OTHER_IMAGE_FILE, self::THUMBNAIL_FILE, self::STALE_THUMBNAIL_FILE, self::KEPT_IMAGE_FILE, self::KEPT_THUMBNAIL_FILE, self::QUERY_THUMBNAIL_FILE, self::KEPT_QUERY_THUMBNAIL_FILE] as $file) {
            $this->mediaDirectory->writeFile($file, 'image');
        }
    }

    protected function tearDown(): void
    {
        $this->mediaDirectory->delete(self::PRODUCT_IMAGE_FILE);
        $this->mediaDirectory->delete(self::KEPT_IMAGE_FILE);
        $this->mediaDirectory->delete('pio_cache/c/l');
        $this->mediaDirectory->delete(self::THUMBNAIL_DIRECTORY);
    }

    public function testUnreferencedImageIsRemovedWithRelatedFiles(): void
    {
        $removedFiles = [];

        $cleanupResult = $this->createCleaner()->cleanup(false, function (string $file) use (&$removedFiles): void {
            $removedFiles[] = $file;
        });

        $this->assertEqualsCanonicalizing([self::PRODUCT_IMAGE_FILE, self::PIO_WEBP_FILE, self::PIO_LEGACY_FILE, self::THUMBNAIL_FILE, self::STALE_THUMBNAIL_FILE, self::QUERY_THUMBNAIL_FILE], $removedFiles);
        $this->assertFalse($this->mediaDirectory->isExist(self::PRODUCT_IMAGE_FILE));
        $this->assertFalse($this->mediaDirectory->isExist(self::PIO_WEBP_FILE));
        $this->assertFalse($this->mediaDirectory->isExist(self::PIO_LEGACY_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::PIO_OTHER_IMAGE_FILE));
        $this->assertFalse($this->mediaDirectory->isExist(self::THUMBNAIL_FILE));
        $this->assertFalse($this->mediaDirectory->isExist(self::STALE_THUMBNAIL_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::KEPT_THUMBNAIL_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::KEPT_QUERY_THUMBNAIL_FILE));
        $this->assertSame(1, $cleanupResult->getImageCount());
        $this->assertSame(6, $cleanupResult->getFileCount());
        $this->assertSame(30, $cleanupResult->getFreedBytes());
    }

    public function testDryRunKeepsFiles(): void
    {
        $cleanupResult = $this->createCleaner()->cleanup(true);

        $this->assertTrue($this->mediaDirectory->isExist(self::PRODUCT_IMAGE_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::PIO_WEBP_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::THUMBNAIL_FILE));
        $this->assertSame(1, $cleanupResult->getImageCount());
        $this->assertSame(6, $cleanupResult->getFileCount());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testGalleryImageOfProductIsKept(): void
    {
        $this->addGalleryValue((int) $this->fixtures->get('product')->getId());

        $cleanupResult = $this->createCleaner()->cleanup(false);

        $this->assertTrue($this->mediaDirectory->isExist(self::PRODUCT_IMAGE_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::PIO_WEBP_FILE));
        $this->assertTrue($this->mediaDirectory->isExist(self::THUMBNAIL_FILE));
        $this->assertSame(0, $cleanupResult->getImageCount());
    }

    public function testGalleryImageOfDeletedProductIsRemoved(): void
    {
        $this->addGalleryValue(null);

        $this->createCleaner()->cleanup(false);

        $this->assertFalse($this->mediaDirectory->isExist(self::PRODUCT_IMAGE_FILE));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testImageAttributeValueIsKept(): void
    {
        $this->objectManager->get(\Magento\Catalog\Model\ResourceModel\Product\Action::class)
            ->updateAttributes([(int) $this->fixtures->get('product')->getId()], ['small_image' => ltrim(self::IMAGE_PATH, '/')], 0);

        $this->createCleaner()->cleanup(false);

        $this->assertTrue($this->mediaDirectory->isExist(self::PRODUCT_IMAGE_FILE));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testImageInConfiguredAttributeIsKept(): void
    {
        $this->objectManager->get(\Magento\Catalog\Model\ResourceModel\Product\Action::class)
            ->updateAttributes([(int) $this->fixtures->get('product')->getId()], ['meta_title' => self::IMAGE_PATH], 0);
        $imageReference = $this->objectManager->create(\MageSuite\ImageCleaner\Model\ResourceModel\ImageReference::class, ['attributeCodes' => ['meta_title']]);

        $this->createCleaner($imageReference)->cleanup(false);

        $this->assertTrue($this->mediaDirectory->isExist(self::PRODUCT_IMAGE_FILE));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, ['sku' => self::IMAGE_PATH], as: 'product')]
    public function testImageInConfiguredStaticAttributeIsKept(): void
    {
        $imageReference = $this->objectManager->create(\MageSuite\ImageCleaner\Model\ResourceModel\ImageReference::class, ['attributeCodes' => ['sku']]);

        $this->createCleaner($imageReference)->cleanup(false);

        $this->assertTrue($this->mediaDirectory->isExist(self::PRODUCT_IMAGE_FILE));
    }

    protected function addGalleryValue(?int $productId): void
    {
        $galleryResource = $this->objectManager->get(\Magento\Catalog\Model\ResourceModel\Product\Gallery::class);
        $mediaGalleryAttributeId = $this->objectManager->get(\Magento\Eav\Model\Config::class)->getAttribute(\Magento\Catalog\Model\Product::ENTITY, 'media_gallery')->getId();
        $valueId = $galleryResource->insertGallery(['attribute_id' => $mediaGalleryAttributeId, 'value' => strtoupper(self::IMAGE_PATH), 'media_type' => 'image']);

        if ($productId !== null) {
            $galleryResource->bindValueToEntity($valueId, $productId);
        }
    }

    protected function createCleaner(?\MageSuite\ImageCleaner\Model\ResourceModel\ImageReference $imageReference = null): \MageSuite\ImageCleaner\Service\ProductImageCleaner
    {
        $productImageFileProvider = $this->createMock(\MageSuite\ImageCleaner\Model\ProductImageFileProvider::class);
        $productImageFileProvider->method('getFiles')->willReturnCallback(fn (): \Generator => yield self::IMAGE_PATH);

        return $this->objectManager->create(\MageSuite\ImageCleaner\Service\ProductImageCleaner::class, [
            'productImageFileProvider' => $productImageFileProvider,
            'imageReference' => $imageReference ?? $this->objectManager->create(\MageSuite\ImageCleaner\Model\ResourceModel\ImageReference::class),
            'resizedImageFileProvider' => $this->objectManager->create(\MageSuite\ImageCleaner\Model\ResizedImageFileProvider::class, ['directories' => [self::THUMBNAIL_DIRECTORY]]),
        ]);
    }
}
