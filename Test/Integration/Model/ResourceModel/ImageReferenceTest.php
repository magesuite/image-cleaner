<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Test\Integration\Model\ResourceModel;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ImageReferenceTest extends \PHPUnit\Framework\TestCase
{
    protected const string IMAGE_PATH = '/c/l/cleanup_reference_image.png';

    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \Magento\TestFramework\Fixture\DataFixtureStorage $fixtures;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->fixtures = $this->objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testGalleryImageOfProductIsReferenced(): void
    {
        $this->addGalleryValue($this->getProductLinkId());

        $this->assertSame([], $this->createImageReference()->getUnreferencedPaths([self::IMAGE_PATH]));
    }

    public function testGalleryImageOfDeletedProductIsUnreferenced(): void
    {
        $this->addGalleryValue(null);

        $this->assertSame([self::IMAGE_PATH], $this->createImageReference()->getUnreferencedPaths([self::IMAGE_PATH]));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testImageAttributeValueIsReferenced(): void
    {
        $this->updateProductAttribute('small_image', ltrim(self::IMAGE_PATH, '/'));

        $this->assertSame([], $this->createImageReference()->getUnreferencedPaths([self::IMAGE_PATH]));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testImageInConfiguredAttributeIsReferenced(): void
    {
        $this->updateProductAttribute('meta_title', self::IMAGE_PATH);

        $this->assertSame([], $this->createImageReference(['meta_title'])->getUnreferencedPaths([self::IMAGE_PATH]));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, ['sku' => self::IMAGE_PATH], as: 'product')]
    public function testImageInConfiguredStaticAttributeIsReferenced(): void
    {
        $this->assertSame([], $this->createImageReference(['sku'])->getUnreferencedPaths([self::IMAGE_PATH]));
    }

    protected function addGalleryValue(?int $productLinkId): void
    {
        $galleryResource = $this->objectManager->get(\Magento\Catalog\Model\ResourceModel\Product\Gallery::class);
        $mediaGalleryAttributeId = $this->objectManager->get(\Magento\Eav\Model\Config::class)->getAttribute(\Magento\Catalog\Model\Product::ENTITY, 'media_gallery')->getId();
        $valueId = $galleryResource->insertGallery(['attribute_id' => $mediaGalleryAttributeId, 'value' => strtoupper(self::IMAGE_PATH), 'media_type' => 'image']);

        if ($productLinkId !== null) {
            $galleryResource->bindValueToEntity($valueId, $productLinkId);
        }
    }

    protected function getProductLinkId(): int
    {
        $linkField = $this->objectManager->get(\Magento\Framework\EntityManager\MetadataPool::class)->getMetadata(\Magento\Catalog\Api\Data\ProductInterface::class)->getLinkField();

        return (int) $this->fixtures->get('product')->getData($linkField);
    }

    protected function updateProductAttribute(string $attributeCode, string $value): void
    {
        $this->objectManager->get(\Magento\Catalog\Model\ResourceModel\Product\Action::class)->updateAttributes([(int) $this->fixtures->get('product')->getId()], [$attributeCode => $value], 0);
    }

    protected function createImageReference(array $attributeCodes = []): \MageSuite\ImageCleaner\Model\ResourceModel\ImageReference
    {
        $arguments = $attributeCodes === [] ? [] : ['attributeCodes' => $attributeCodes];

        return $this->objectManager->create(\MageSuite\ImageCleaner\Model\ResourceModel\ImageReference::class, $arguments);
    }
}
