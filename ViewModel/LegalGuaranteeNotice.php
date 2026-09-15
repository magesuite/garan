<?php

declare(strict_types=1);

namespace MageSuite\Garan\ViewModel;

class LegalGuaranteeNotice implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public const IMAGE_MEDIA_PATH = 'garan/legal_guarantee_notice/';

    public function __construct(
        protected \MageSuite\Garan\Helper\Configuration $configuration,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->configuration->isLegalGuaranteeNoticeEnabled($storeId);
    }

    public function getImageUrl(?int $storeId = null): ?string
    {
        $image = $this->configuration->getLegalGuaranteeNoticeImage($storeId);

        if (!$image) {
            return null;
        }

        $storeId = $storeId ?? (int)$this->storeManager->getStore()->getId();

        return $this->storeManager->getStore($storeId)->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA)
            . self::IMAGE_MEDIA_PATH . $image;
    }

    public function getExternalUrl(?int $storeId = null): ?string
    {
        return $this->configuration->getLegalGuaranteeNoticeExternalUrl($storeId);
    }

    public function isVisibleInDescription(?int $storeId = null): bool
    {
        return $this->configuration->isLegalGuaranteeNoticeVisibleInDescription($storeId);
    }

    public function isVisibleInTopBar(?int $storeId = null): bool
    {
        return $this->configuration->isLegalGuaranteeNoticeVisibleInTopBar($storeId);
    }

    public function isVisibleInCheckout(?int $storeId = null): bool
    {
        return $this->configuration->isLegalGuaranteeNoticeVisibleInCheckout($storeId);
    }

    public function isVisibleInEmail(?int $storeId = null): bool
    {
        return $this->configuration->isLegalGuaranteeNoticeVisibleInEmail($storeId);
    }
}
