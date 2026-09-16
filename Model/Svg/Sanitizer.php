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

    public function sanitizeIfSvgContent(string $filePath): void
    {
        $cleanContent = $this->sanitize($this->fileDriver->fileGetContents($filePath));

        if ($cleanContent === null) {
            return;
        }

        $this->fileDriver->filePutContents($filePath, $cleanContent);
    }

    public function sanitizeSvgFile(string $filePath): void
    {
        $cleanContent = $this->sanitize($this->fileDriver->fileGetContents($filePath));

        if ($cleanContent === null) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The uploaded file is not a valid SVG template.')
            );
        }

        $this->fileDriver->filePutContents($filePath, $cleanContent);
    }

    public function sanitizeForRendering(string $content): ?string
    {
        return $this->sanitize($content);
    }

    protected function sanitize(string $dirtyContent): ?string
    {
        $sanitizer = $this->sanitizerFactory->create();
        $sanitizer->removeRemoteReferences(true);
        $cleanContent = $sanitizer->sanitize($dirtyContent);

        if ($cleanContent === false || $cleanContent === '' || !$this->hasSvgRoot($cleanContent)) {
            return null;
        }

        return $cleanContent;
    }

    protected function hasSvgRoot(string $xml): bool
    {
        $previousSetting = libxml_use_internal_errors(true);

        try {
            $document = new \DOMDocument();

            return $document->loadXML($xml) !== false
                && $document->documentElement !== null
                && strtolower($document->documentElement->localName) === 'svg';
        } finally {
            libxml_use_internal_errors($previousSetting);
        }
    }
}
