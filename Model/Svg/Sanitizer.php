<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Svg;

class Sanitizer
{
    public function __construct(
        protected \Magento\Framework\Filesystem\Driver\File $fileDriver,
        protected \Magento\Framework\Filesystem\Io\File $fileIo
    ) {
    }

    public function isSvgFile(string $fileName): bool
    {
        return strtolower((string)($this->fileIo->getPathInfo($fileName)['extension'] ?? '')) === 'svg';
    }

    public function sanitizeFile(string $filePath): void
    {
        $dirtyContent = $this->fileDriver->fileGetContents($filePath);

        $sanitizer = new \enshrined\svgSanitize\Sanitizer();
        $sanitizer->removeRemoteReferences(true);
        $cleanContent = $sanitizer->sanitize($dirtyContent);

        if ($cleanContent === false || $cleanContent === '') {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The uploaded SVG file is invalid and could not be sanitized.')
            );
        }

        $this->fileDriver->filePutContents($filePath, $cleanContent);
    }
}
