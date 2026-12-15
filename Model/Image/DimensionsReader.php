<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Image;

class DimensionsReader
{
    public function __construct(
        protected \Magento\Framework\Filesystem\Driver\File $fileDriver,
        protected \Magento\Framework\Image\Factory $imageFactory,
        protected \MageSuite\Garan\Model\Svg\Sanitizer $svgSanitizer,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function read(string $absolutePath): ?array
    {
        if ($this->svgSanitizer->hasSvgExtension($absolutePath) || !$this->fileDriver->isExists($absolutePath)) {
            return null;
        }

        try {
            $image = $this->imageFactory->create($absolutePath);
            $width = (int) $image->getOriginalWidth();
            $height = (int) $image->getOriginalHeight();
        } catch (\Throwable $exception) {
            $this->logger->warning(sprintf('Garan could not read image dimensions from %s: %s', $absolutePath, $exception->getMessage()));

            return null;
        }

        if (!$width || !$height) {
            return null;
        }

        return ['width' => $width, 'height' => $height];
    }
}
