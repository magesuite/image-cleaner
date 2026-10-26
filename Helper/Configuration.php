<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Helper;

class Configuration
{
    protected const string XML_PATH_CRON_ENABLED = 'image_cleaner/cron/enabled';
    protected const string XML_PATH_CRON_FILE_LIMIT = 'image_cleaner/cron/file_limit';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isCronEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_CRON_ENABLED);
    }

    public function getCronFileLimit(): int
    {
        return (int) $this->scopeConfig->getValue(self::XML_PATH_CRON_FILE_LIMIT);
    }
}
