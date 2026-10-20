<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Model\ResourceModel;

class ImageReference
{
    protected const string MEDIA_IMAGE_INPUT = 'media_image';

    public function __construct(
        protected \Magento\Framework\App\ResourceConnection $resourceConnection,
        protected \Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory $attributeCollectionFactory,
        protected array $attributeCodes = []
    ) {
    }

    public function getUnreferencedPaths(array $imagePaths): array
    {
        $referencedPaths = array_flip(array_map(fn (string $imagePath): string => $this->normalizePath($imagePath), $this->getReferencedPaths($imagePaths)));

        return array_values(array_filter($imagePaths, fn (string $imagePath): bool => !isset($referencedPaths[$this->normalizePath($imagePath)])));
    }

    protected function getReferencedPaths(array $imagePaths): array
    {
        if ($imagePaths === []) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $values = $this->getStoredValueVariants($imagePaths);
        $selects = [$this->getGallerySelect($values), ...$this->getAttributeValueSelects($values)];

        return $connection->fetchCol($connection->select()->union($selects, \Magento\Framework\DB\Select::SQL_UNION));
    }

    protected function getGallerySelect(array $values): \Magento\Framework\DB\Select
    {
        return $this->resourceConnection->getConnection()->select()
            ->from(['gallery' => $this->resourceConnection->getTableName(\Magento\Catalog\Model\ResourceModel\Product\Gallery::GALLERY_TABLE)], ['value'])
            ->joinInner(
                ['gallery_entity' => $this->resourceConnection->getTableName(\Magento\Catalog\Model\ResourceModel\Product\Gallery::GALLERY_VALUE_TO_ENTITY_TABLE)],
                'gallery_entity.value_id = gallery.value_id',
                []
            )
            ->where('gallery.value IN (?)', $values);
    }

    protected function getAttributeValueSelects(array $values): array
    {
        $selects = [];
        $attributeIdsByTable = [];

        foreach ($this->getImageAttributes() as $attribute) {
            if ($attribute->isStatic()) {
                $selects[] = $this->getStaticAttributeSelect($attribute, $values);

                continue;
            }

            $attributeIdsByTable[$attribute->getBackendTable()][] = (int) $attribute->getId();
        }

        foreach ($attributeIdsByTable as $table => $attributeIds) {
            $selects[] = $this->resourceConnection->getConnection()->select()
                ->from($table, ['value'])
                ->where('attribute_id IN (?)', $attributeIds)
                ->where('value IN (?)', $values);
        }

        return $selects;
    }

    protected function getStaticAttributeSelect(\Magento\Catalog\Model\ResourceModel\Eav\Attribute $attribute, array $values): \Magento\Framework\DB\Select
    {
        $attributeCode = $attribute->getAttributeCode();

        return $this->resourceConnection->getConnection()->select()
            ->from($attribute->getBackendTable(), ['value' => $attributeCode])
            ->where(sprintf('%s IN (?)', $this->resourceConnection->getConnection()->quoteIdentifier($attributeCode)), $values);
    }

    protected function getImageAttributes(): \Magento\Catalog\Model\ResourceModel\Product\Attribute\Collection
    {
        $attributeCollection = $this->attributeCollectionFactory->create();

        if ($this->attributeCodes === []) {
            $attributeCollection->addFieldToFilter('frontend_input', self::MEDIA_IMAGE_INPUT);

            return $attributeCollection;
        }

        $attributeCollection->addFieldToFilter(['frontend_input', 'attribute_code'], [['eq' => self::MEDIA_IMAGE_INPUT], ['in' => array_values($this->attributeCodes)]]);

        return $attributeCollection;
    }

    protected function getStoredValueVariants(array $imagePaths): array
    {
        $values = [];

        foreach ($imagePaths as $imagePath) {
            $values[] = $imagePath;
            $values[] = ltrim($imagePath, '/');
        }

        return $values;
    }

    protected function normalizePath(string $imagePath): string
    {
        return mb_strtolower(ltrim($imagePath, '/'));
    }
}
