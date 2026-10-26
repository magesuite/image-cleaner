<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Test\Integration\Model;

class OptimizedImageFileProviderTest extends \PHPUnit\Framework\TestCase
{
    protected const string PIO_DIRECTORY = 'cleanup_optimized_pio';
    protected const string OPTIMIZED_FILE = 'cleanup_optimized_pio/c/l/cleanup_optimized.jpg_178a21aee528.webp';
    protected const string OTHER_IMAGE_FILE = 'cleanup_optimized_pio/c/l/cleanup_optimized.jpg_front.jpg_178a21aee528.webp';
    protected const string FILE_WITHOUT_HASH = 'cleanup_optimized_pio/c/l/cleanup_optimized.jpg';
    protected const string NON_PRODUCT_FILE = 'cleanup_optimized_pio/wysiwyg/c/l/cleanup_optimized.jpg_178a21aee528.webp';

    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->mediaDirectory = $this->objectManager->get(\Magento\Framework\Filesystem::class)->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        foreach ([self::OPTIMIZED_FILE, self::OTHER_IMAGE_FILE, self::FILE_WITHOUT_HASH, self::NON_PRODUCT_FILE] as $file) {
            $this->mediaDirectory->writeFile($file, 'image');
        }
    }

    protected function tearDown(): void
    {
        $this->mediaDirectory->delete(self::PIO_DIRECTORY);
    }

    public function testOnlyOptimizedCopiesOfProductImagesAreMappedToTheirImage(): void
    {
        $optimizedImageFileProvider = $this->objectManager->create(\MageSuite\ImageCleaner\Model\OptimizedImageFileProvider::class, ['directories' => [self::PIO_DIRECTORY]]);

        $files = iterator_to_array($optimizedImageFileProvider->getFiles());

        $this->assertEqualsCanonicalizing([self::OPTIMIZED_FILE => '/c/l/cleanup_optimized.jpg', self::OTHER_IMAGE_FILE => '/c/l/cleanup_optimized.jpg_front.jpg'], $files);
    }
}
