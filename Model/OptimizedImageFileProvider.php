<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Model;

class OptimizedImageFileProvider extends \MageSuite\ImageCleaner\Model\AbstractDerivedImageFileProvider
{
    protected const string OPTIMIZED_FILE_REGEX = '#^(/[^/]/[^/]/)(.+)_[0-9a-f]+\.[a-z0-9]+$#iu';

    protected function getImagePath(string $relativePath): ?string
    {
        if (preg_match(self::OPTIMIZED_FILE_REGEX, $relativePath, $matches) !== 1) {
            return null;
        }

        return sprintf('%s%s', $matches[1], $matches[2]);
    }
}
