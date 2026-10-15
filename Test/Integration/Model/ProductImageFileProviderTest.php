<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Test\Integration\Model;

class ProductImageFileProviderTest extends \PHPUnit\Framework\TestCase
{
    protected const string OLD_IMAGE_FILE = 'catalog/product/c/l/cleanup_provider_old.png';
    protected const string NEW_IMAGE_FILE = 'catalog/product/c/l/cleanup_provider_new.png';
    protected const string HIDDEN_FILE = 'catalog/product/c/l/.cleanup_provider_hidden';
    protected const string ROOT_FILE = 'catalog/product/cleanup_provider_root.png';
    protected const string NON_DISPERSION_FILE = 'catalog/product/cleanup_provider/c/l/cleanup_provider_old.png';
    protected const string LINKED_IMAGE_FILE = 'catalog/product/cleanup_provider_target/l/cleanup_provider_linked.png';
    protected const string SYMLINKED_DISPERSION_DIRECTORY = 'catalog/product/ż';
    protected const int MINIMUM_FILE_AGE = 3600;

    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->mediaDirectory = $this->objectManager->get(\Magento\Framework\Filesystem::class)->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        foreach ([self::OLD_IMAGE_FILE, self::NEW_IMAGE_FILE, self::HIDDEN_FILE, self::ROOT_FILE, self::NON_DISPERSION_FILE] as $file) {
            $this->mediaDirectory->writeFile($file, 'image');
            $this->mediaDirectory->touch($file, $file === self::NEW_IMAGE_FILE ? time() : time() - self::MINIMUM_FILE_AGE * 2);
        }
    }

    protected function tearDown(): void
    {
        foreach ([self::OLD_IMAGE_FILE, self::NEW_IMAGE_FILE, self::HIDDEN_FILE, self::ROOT_FILE] as $file) {
            $this->mediaDirectory->delete($file);
        }

        $this->mediaDirectory->delete('catalog/product/cleanup_provider');

        $symlinkPath = $this->mediaDirectory->getAbsolutePath(self::SYMLINKED_DISPERSION_DIRECTORY);

        if (is_link($symlinkPath)) {
            unlink($symlinkPath);
        }

        $this->mediaDirectory->delete('catalog/product/cleanup_provider_target');
    }

    public function testSymlinkedDispersionDirectoryIsNotReturned(): void
    {
        $this->mediaDirectory->writeFile(self::LINKED_IMAGE_FILE, 'image');
        symlink($this->mediaDirectory->getAbsolutePath('catalog/product/cleanup_provider_target'), $this->mediaDirectory->getAbsolutePath(self::SYMLINKED_DISPERSION_DIRECTORY));

        $files = iterator_to_array($this->objectManager->create(\MageSuite\ImageCleaner\Model\ProductImageFileProvider::class, ['minimumFileAge' => 0])->getFiles(), false);

        $this->assertEmpty(array_filter($files, fn (string $file): bool => str_starts_with($file, '/ż')));
    }

    public function testOnlyOldFilesInDispersionDirectoriesAreReturned(): void
    {
        $productImageFileProvider = $this->objectManager->create(\MageSuite\ImageCleaner\Model\ProductImageFileProvider::class, [
            'minimumFileAge' => self::MINIMUM_FILE_AGE,
        ]);

        $files = iterator_to_array($productImageFileProvider->getFiles(), false);

        $this->assertContains('/c/l/cleanup_provider_old.png', $files);
        $this->assertNotContains('/c/l/cleanup_provider_new.png', $files);
        $this->assertNotContains('/c/l/.cleanup_provider_hidden', $files);
        $this->assertNotContains('/cleanup_provider_root.png', $files);
        $this->assertNotContains('/cleanup_provider/c/l/cleanup_provider_old.png', $files);
    }
}
