<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\NoticeLabel;

class ImageDimensionsWriter
{
    protected \Magento\Framework\Filesystem\Directory\ReadInterface $mediaDirectory;

    public function __construct(
        protected \MageSuite\Garan\Model\Image\DimensionsReader $dimensionsReader,
        protected \Magento\Framework\App\Config\Storage\WriterInterface $configWriter,
        \Magento\Framework\Filesystem $filesystem
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
    }

    public function save(string $image, string $scope, int $scopeId): void
    {
        $dimensions = $this->dimensionsReader->read($this->mediaDirectory->getAbsolutePath(sprintf('%s%s', \MageSuite\Garan\ViewModel\NoticeLabel::IMAGE_MEDIA_PATH, $image)));

        $this->configWriter->save(\MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE_WIDTH, (string)($dimensions['width'] ?? 0), $scope, $scopeId);
        $this->configWriter->save(\MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE_HEIGHT, (string)($dimensions['height'] ?? 0), $scope, $scopeId);
    }

    public function delete(string $scope, int $scopeId): void
    {
        $this->configWriter->delete(\MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE_WIDTH, $scope, $scopeId);
        $this->configWriter->delete(\MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE_HEIGHT, $scope, $scopeId);
    }
}
