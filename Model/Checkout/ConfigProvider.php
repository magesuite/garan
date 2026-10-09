<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Checkout;

class ConfigProvider implements \Magento\Checkout\Model\ConfigProviderInterface
{
    public function __construct(
        protected \MageSuite\Garan\ViewModel\NoticeLabel $noticeLabel,
        protected \Magento\Checkout\Model\Session $checkoutSession,
        protected \MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker $hiddenNoticeLabelChecker
    ) {
    }

    public function getConfig(): array
    {
        return [
            'garanNoticeLabel' => [
                'enabled' => $this->isEnabled(),
                'imageUrl' => $this->noticeLabel->getImageUrl(),
                'externalUrl' => $this->noticeLabel->getExternalUrl(),
            ],
        ];
    }

    protected function isEnabled(): bool
    {
        if (!$this->noticeLabel->isEnabled() || !$this->noticeLabel->isVisibleInCheckout()) {
            return false;
        }

        return !$this->hiddenNoticeLabelChecker->isHiddenForQuote($this->checkoutSession->getQuote());
    }
}
