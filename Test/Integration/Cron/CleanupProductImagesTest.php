<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Test\Integration\Cron;

class CleanupProductImagesTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Framework\ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
    }

    #[\Magento\TestFramework\Fixture\Config('image_cleaner/cron/enabled', '0')]
    public function testDisabledCronDoesNotCleanUp(): void
    {
        $productImageCleaner = $this->createMock(\MageSuite\ImageCleaner\Service\ProductImageCleaner::class);
        $productImageCleaner->expects($this->never())->method('cleanup');

        $this->objectManager->create(\MageSuite\ImageCleaner\Cron\CleanupProductImages::class, ['productImageCleaner' => $productImageCleaner])->execute();
    }

    #[\Magento\TestFramework\Fixture\Config('image_cleaner/cron/enabled', '1')]
    public function testEnabledCronCleansUpWithFileLimit(): void
    {
        $productImageCleaner = $this->createMock(\MageSuite\ImageCleaner\Service\ProductImageCleaner::class);
        $productImageCleaner->expects($this->once())->method('cleanup')->with(false, null, 10000)->willReturn($this->objectManager->create(\MageSuite\ImageCleaner\Model\Data\CleanupResult::class));

        $this->objectManager->create(\MageSuite\ImageCleaner\Cron\CleanupProductImages::class, ['productImageCleaner' => $productImageCleaner])->execute();
    }
}
