<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Test\Integration\Model;

class RelatedFileLocatorTest extends \PHPUnit\Framework\TestCase
{
    protected const string CACHE_DIRECTORY = 'cleanup_locator_cache';
    protected const string RELATED_FILE = 'cleanup_locator_cache/c/l/cleanup_locator.jpg_178a21aee528.webp';
    protected const string OTHER_IMAGE_FILE = 'cleanup_locator_cache/c/l/cleanup_locator.jpg_front.jpg_178a21aee528.webp';

    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->mediaDirectory = $this->objectManager->get(\Magento\Framework\Filesystem::class)->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        foreach ([self::RELATED_FILE, self::OTHER_IMAGE_FILE] as $file) {
            $this->mediaDirectory->writeFile($file, 'image');
        }
    }

    protected function tearDown(): void
    {
        $this->mediaDirectory->delete(self::CACHE_DIRECTORY);
    }

    public function testFilesOfImageWithSamePrefixAreNotRelated(): void
    {
        $relatedFileLocator = $this->objectManager->create(\MageSuite\ImageCleaner\Model\RelatedFileLocator::class, ['directories' => [self::CACHE_DIRECTORY]]);

        $this->assertSame([self::RELATED_FILE], $relatedFileLocator->getRelatedFiles('/c/l/cleanup_locator.jpg'));
    }
}
