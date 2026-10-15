<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Model;

class ResizedImageFileProvider
{
    protected const int IMAGE_PATH_SEGMENT_COUNT = 3;
    protected const string QUERY_SEPARATOR = '?';

    public function __construct(
        protected \Magento\Framework\Filesystem $filesystem,
        protected array $directories = []
    ) {
    }

    public function getFiles(): \Generator
    {
        $mediaDirectory = $this->filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        foreach ($this->directories as $directory) {
            if (!$mediaDirectory->isDirectory($directory)) {
                continue;
            }

            yield from $this->getDirectoryFiles(rtrim($mediaDirectory->getAbsolutePath($directory), '/'), rtrim($directory, '/'));
        }
    }

    protected function getDirectoryFiles(string $absoluteDirectory, string $directory): \Generator
    {
        foreach ($this->createIterator($absoluteDirectory) as $file) {
            if (!$file->isFile()) {
                continue;
            }

            $relativePath = substr($file->getPathname(), strlen($absoluteDirectory));
            $imagePath = $this->getImagePath($relativePath);

            if ($imagePath !== null) {
                yield sprintf('%s%s', $directory, $relativePath) => $imagePath;
            }
        }
    }

    protected function getImagePath(string $relativePath): ?string
    {
        $segments = array_slice(explode('/', $relativePath), -self::IMAGE_PATH_SEGMENT_COUNT);

        if (count($segments) < self::IMAGE_PATH_SEGMENT_COUNT || mb_strlen($segments[0]) !== 1 || mb_strlen($segments[1]) !== 1) {
            return null;
        }

        return sprintf('/%s/%s/%s', $segments[0], $segments[1], strtok($segments[2], self::QUERY_SEPARATOR));
    }

    protected function createIterator(string $absoluteDirectory): \RecursiveIteratorIterator
    {
        $directoryIterator = new \RecursiveDirectoryIterator($absoluteDirectory, \FilesystemIterator::SKIP_DOTS);
        $filterIterator = new \RecursiveCallbackFilterIterator($directoryIterator, fn (\SplFileInfo $file): bool => !str_starts_with($file->getFilename(), '.'));

        return new \RecursiveIteratorIterator($filterIterator);
    }
}
