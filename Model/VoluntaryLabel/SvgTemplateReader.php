<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\VoluntaryLabel;

class SvgTemplateReader
{
    public const UPLOAD_DIR = '/garan/voluntary_label/';

    protected \Magento\Framework\Filesystem\Directory\ReadInterface $mediaDirectory;

    public function __construct(
        protected \MageSuite\Garan\Helper\Configuration $configuration,
        protected \Magento\Framework\Filesystem\Driver\File $fileDriver,
        protected \Psr\Log\LoggerInterface $logger,
        protected \MageSuite\Garan\Model\Svg\Sanitizer $svgSanitizer,
        \Magento\Framework\Filesystem $filesystem
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
    }

    public function read(?int $storeId = null): ?string
    {
        $fileName = $this->configuration->getVoluntaryLabelTemplatePath($storeId);

        if ($fileName === null) {
            return null;
        }

        $path = $this->mediaDirectory->getAbsolutePath(self::UPLOAD_DIR . $fileName);

        if (!$this->fileDriver->isExists($path)) {
            $this->logger->warning(sprintf('Garan voluntary label template is missing on disk: %s', $path));

            return null;
        }

        $content = $this->fileDriver->fileGetContents($path);
        $sanitizedContent = $this->svgSanitizer->sanitizeForRendering($content);

        if ($sanitizedContent === null) {
            $this->logger->warning(sprintf('Garan voluntary label template failed sanitization: %s', $path));
        }

        return $sanitizedContent;
    }
}
