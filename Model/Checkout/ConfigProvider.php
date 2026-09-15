<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Checkout;

class ConfigProvider implements \Magento\Checkout\Model\ConfigProviderInterface
{
    public function __construct(
        protected \MageSuite\Garan\ViewModel\LegalGuaranteeNotice $legalGuaranteeNotice
    ) {
    }

    public function getConfig(): array
    {
        return [
            'garanLegalGuaranteeNotice' => [
                'enabled' => $this->legalGuaranteeNotice->isEnabled() && $this->legalGuaranteeNotice->isVisibleInCheckout(),
                'imageUrl' => $this->legalGuaranteeNotice->getImageUrl(),
                'externalUrl' => $this->legalGuaranteeNotice->getExternalUrl(),
            ],
        ];
    }
}
