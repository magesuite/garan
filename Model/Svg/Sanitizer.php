<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Svg;

class Sanitizer
{
    public function __construct(
        protected \Magento\Framework\Filesystem\Driver\File $fileDriver,
        protected \enshrined\svgSanitize\SanitizerFactory $sanitizerFactory
    ) {
    }

    public function looksLikeSvgContent(string $content): bool
    {
        return (bool) preg_match('/^\s*(<\?xml\b[^>]*>\s*)?(<!--.*?-->\s*)*<svg\b/is', $content);
    }

    public function sanitizeIfSvgContent(string $filePath): void
    {
        $content = $this->fileDriver->fileGetContents($filePath);

        if (!$this->looksLikeSvgContent($content)) {
            return;
        }

        $this->fileDriver->filePutContents($filePath, $this->sanitizeOrFail($content));
    }

    public function sanitizeSvgFile(string $filePath): void
    {
        $content = $this->fileDriver->fileGetContents($filePath);

        if (!$this->looksLikeSvgContent($content)) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The uploaded file is not a valid SVG template.')
            );
        }

        $this->fileDriver->filePutContents($filePath, $this->sanitizeOrFail($content));
    }

    public function sanitizeForRendering(string $content): ?string
    {
        $cleanContent = $this->createSanitizer()->sanitize($content);

        return $cleanContent !== false && $cleanContent !== '' ? $cleanContent : null;
    }

    protected function sanitizeOrFail(string $dirtyContent): string
    {
        $cleanContent = $this->createSanitizer()->sanitize($dirtyContent);

        if ($cleanContent === false || $cleanContent === '') {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The uploaded SVG file is invalid and could not be sanitized.')
            );
        }

        return $cleanContent;
    }

    protected function createSanitizer(): \enshrined\svgSanitize\Sanitizer
    {
        $sanitizer = $this->sanitizerFactory->create();
        $sanitizer->removeRemoteReferences(true);

        return $sanitizer;
    }
}
