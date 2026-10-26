<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Model;

class ResizedImageFileProvider extends \MageSuite\ImageCleaner\Model\AbstractDerivedImageFileProvider
{
    protected const int IMAGE_PATH_SEGMENT_COUNT = 3;
    protected const string QUERY_SEPARATOR = '?';

    protected function getImagePath(string $relativePath): ?string
    {
        $segments = array_slice(explode('/', $relativePath), -self::IMAGE_PATH_SEGMENT_COUNT);

        if (count($segments) < self::IMAGE_PATH_SEGMENT_COUNT || mb_strlen($segments[0]) !== 1 || mb_strlen($segments[1]) !== 1) {
            return null;
        }

        return sprintf('/%s/%s/%s', $segments[0], $segments[1], strtok($segments[2], self::QUERY_SEPARATOR));
    }
}
