<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Checkout;

class ConfigProvider implements \Magento\Checkout\Model\ConfigProviderInterface
{
    public function __construct(
        protected \MageSuite\Garan\ViewModel\NoticeLabel $noticeLabel
    ) {
    }

    public function getConfig(): array
    {
        return [
            'garanNoticeLabel' => [
                'enabled' => $this->noticeLabel->isEnabled() && $this->noticeLabel->isVisibleInCheckout(),
                'imageUrl' => $this->noticeLabel->getImageUrl(),
                'externalUrl' => $this->noticeLabel->getExternalUrl(),
            ],
        ];
    }
}
