<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\NoticeLabel;

class ImageDimensions
{
    protected \Magento\Framework\Filesystem\Directory\ReadInterface $mediaDirectory;

    public function __construct(
        protected \MageSuite\Garan\Model\Image\DimensionsReader $dimensionsReader,
        protected \MageSuite\Garan\Helper\Configuration $configuration,
        protected \Magento\Framework\App\Config\Storage\WriterInterface $configWriter,
        protected \Magento\Framework\Serialize\SerializerInterface $serializer,
        \Magento\Framework\Filesystem $filesystem
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
    }

    public function get(string $image, ?int $storeId = null): ?array
    {
        $storedDimensions = $this->getStoredDimensions($storeId);

        if (($storedDimensions['image'] ?? null) !== $image || empty($storedDimensions['width']) || empty($storedDimensions['height'])) {
            return null;
        }

        return ['width' => (int)$storedDimensions['width'], 'height' => (int)$storedDimensions['height']];
    }

    public function save(string $image, string $scope, int $scopeId): void
    {
        $dimensions = $this->dimensionsReader->read($this->mediaDirectory->getAbsolutePath(sprintf('%s%s', \MageSuite\Garan\ViewModel\NoticeLabel::IMAGE_MEDIA_PATH, $image)));

        if ($dimensions === null) {
            $this->delete($scope, $scopeId);

            return;
        }

        $value = $this->serializer->serialize(['image' => $image, 'width' => $dimensions['width'], 'height' => $dimensions['height']]);
        $this->configWriter->save(\MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE_DIMENSIONS, $value, $scope, $scopeId);
    }

    public function delete(string $scope, int $scopeId): void
    {
        $this->configWriter->delete(\MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE_DIMENSIONS, $scope, $scopeId);
    }

    protected function getStoredDimensions(?int $storeId): array
    {
        $value = $this->configuration->getNoticeLabelImageDimensions($storeId);

        if ($value === null) {
            return [];
        }

        try {
            $storedDimensions = $this->serializer->unserialize($value);
        } catch (\InvalidArgumentException $exception) {
            return [];
        }

        return is_array($storedDimensions) ? $storedDimensions : [];
    }
}
