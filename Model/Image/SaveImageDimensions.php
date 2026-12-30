<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Image;

class SaveImageDimensions
{
    protected \Magento\Framework\Filesystem\Directory\ReadInterface $mediaDirectory;

    public function __construct(
        protected \MageSuite\Garan\Model\Image\DimensionsReader $dimensionsReader,
        protected \MageSuite\Garan\Model\ResourceModel\ImageDimensions $imageDimensions,
        \Magento\Framework\Filesystem $filesystem
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
    }

    public function execute(string $mediaPath): void
    {
        $dimensions = $this->dimensionsReader->read($this->mediaDirectory->getAbsolutePath($mediaPath));

        if ($dimensions === null) {
            return;
        }

        $this->imageDimensions->save($mediaPath, $dimensions['width'], $dimensions['height']);
    }
}
