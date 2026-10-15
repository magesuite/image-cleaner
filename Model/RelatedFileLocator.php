<?php

declare(strict_types=1);

namespace MageSuite\ImageCleaner\Model;

class RelatedFileLocator
{
    protected const string RELATED_FILE_PATTERN = '%s_*';
    protected const string RELATED_FILE_REGEX = '/(?:^|\/)%s_[0-9a-f]+\.[a-z0-9]+$/i';
    protected const array GLOB_SPECIAL_CHARACTERS = ['\\', '*', '?', '[', ']', '{', '}'];

    public function __construct(
        protected \Magento\Framework\Filesystem $filesystem,
        protected array $directories = []
    ) {
    }

    public function getRelatedFiles(string $imagePath): array
    {
        $separatorPosition = (int) strrpos($imagePath, '/');
        $dispersionPath = substr($imagePath, 0, $separatorPosition);
        $fileName = substr($imagePath, $separatorPosition + 1);
        $relatedFiles = [];

        foreach ($this->directories as $directory) {
            $relatedFiles[] = $this->findRelatedFiles(sprintf('%s%s', rtrim($directory, '/'), $dispersionPath), $fileName);
        }

        return array_merge([], ...$relatedFiles);
    }

    protected function findRelatedFiles(string $directory, string $fileName): array
    {
        $mediaDirectory = $this->filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        if (!$mediaDirectory->isDirectory($directory)) {
            return [];
        }

        $files = $mediaDirectory->search(sprintf(self::RELATED_FILE_PATTERN, $this->escapeGlobPattern($fileName)), $directory);

        return array_values(array_filter($files, fn (string $file): bool => $this->isRelatedFile($file, $fileName) && $mediaDirectory->isFile($file)));
    }

    protected function isRelatedFile(string $file, string $fileName): bool
    {
        return preg_match(sprintf(self::RELATED_FILE_REGEX, preg_quote($fileName, '/')), $file) === 1;
    }

    protected function escapeGlobPattern(string $fileName): string
    {
        $escapedCharacters = array_map(fn (string $character): string => sprintf('\\%s', $character), self::GLOB_SPECIAL_CHARACTERS);

        return str_replace(self::GLOB_SPECIAL_CHARACTERS, $escapedCharacters, $fileName);
    }
}
