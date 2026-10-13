<?php

declare(strict_types=1);

namespace MageSuite\Garan\ViewModel;

class NoticeLabel implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public const IMAGE_MEDIA_PATH = 'garan/notice_label/';

    protected \Magento\Framework\Filesystem\Directory\ReadInterface $mediaDirectory;

    public function __construct(
        protected \MageSuite\Garan\Helper\Configuration $configuration,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \MageSuite\Garan\Model\Image\DimensionsReader $dimensionsReader,
        protected \Magento\Framework\Registry $registry,
        protected \MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker $hiddenNoticeLabelChecker,
        \Magento\Framework\Filesystem $filesystem
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->configuration->isNoticeLabelEnabled($storeId);
    }

    public function getImageUrl(?int $storeId = null): ?string
    {
        $image = $this->configuration->getNoticeLabelImage($storeId);

        if (!$image) {
            return null;
        }

        $storeId = $storeId ?? (int)$this->storeManager->getStore()->getId();

        return $this->storeManager->getStore($storeId)->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA)
            . self::IMAGE_MEDIA_PATH . $image;
    }

    public function getImageDimensions(?int $storeId = null): ?array
    {
        $image = $this->configuration->getNoticeLabelImage($storeId);

        if (!$image) {
            return null;
        }

        return $this->dimensionsReader->read($this->mediaDirectory->getAbsolutePath(self::IMAGE_MEDIA_PATH . $image));
    }

    public function getExternalUrl(?int $storeId = null): ?string
    {
        return $this->configuration->getNoticeLabelExternalUrl($storeId);
    }

    public function isHiddenForCurrentProduct(): bool
    {
        return $this->hiddenNoticeLabelChecker->isHiddenForProduct($this->registry->registry('product'));
    }

    public function isVisibleInDescription(?int $storeId = null): bool
    {
        return $this->configuration->isNoticeLabelVisibleInDescription($storeId);
    }

    public function isVisibleInTopBar(?int $storeId = null): bool
    {
        return $this->configuration->isNoticeLabelVisibleInTopBar($storeId);
    }

    public function isVisibleInCheckout(?int $storeId = null): bool
    {
        return $this->configuration->isNoticeLabelVisibleInCheckout($storeId);
    }

    public function isVisibleInEmail(?int $storeId = null): bool
    {
        return $this->configuration->isNoticeLabelVisibleInEmail($storeId);
    }
}
