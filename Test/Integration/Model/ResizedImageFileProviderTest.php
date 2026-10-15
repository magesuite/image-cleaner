<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Test\Integration\Model;

class ResizedImageFileProviderTest extends \PHPUnit\Framework\TestCase
{
    protected const string THUMBNAIL_DIRECTORY = 'cleanup_resized_thumbnail';
    protected const string THUMBNAIL_FILE = 'cleanup_resized_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_resized.png';
    protected const string SYMLINKED_DIRECTORY = 'cleanup_resized_thumbnail/9aed6a91/image/260x270/110/80/c/l/cleanup_resized_link';
    protected const string LINK_TARGET_FILE = 'cleanup_resized_target/cleanup_resized_kept.png';

    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->mediaDirectory = $this->objectManager->get(\Magento\Framework\Filesystem::class)->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        $this->mediaDirectory->writeFile(self::THUMBNAIL_FILE, 'image');
        $this->mediaDirectory->writeFile(self::LINK_TARGET_FILE, 'image');
        symlink($this->mediaDirectory->getAbsolutePath('cleanup_resized_target'), $this->mediaDirectory->getAbsolutePath(self::SYMLINKED_DIRECTORY));
    }

    protected function tearDown(): void
    {
        $symlinkPath = $this->mediaDirectory->getAbsolutePath(self::SYMLINKED_DIRECTORY);

        if (is_link($symlinkPath)) {
            unlink($symlinkPath);
        }

        $this->mediaDirectory->delete(self::THUMBNAIL_DIRECTORY);
        $this->mediaDirectory->delete('cleanup_resized_target');
    }

    public function testSymlinkedDirectoryIsNotReturnedAsResizedImage(): void
    {
        $resizedImageFileProvider = $this->objectManager->create(\MageSuite\ImageCleaner\Model\ResizedImageFileProvider::class, ['directories' => [self::THUMBNAIL_DIRECTORY]]);

        $files = iterator_to_array($resizedImageFileProvider->getFiles());

        $this->assertSame([self::THUMBNAIL_FILE => '/c/l/cleanup_resized.png'], $files);
    }
}
