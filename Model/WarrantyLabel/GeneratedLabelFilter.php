<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\WarrantyLabel;

class GeneratedLabelFilter
{
    public function __construct(
        protected \MageSuite\Garan\Helper\Configuration $configuration
    ) {
    }

    public function filter(
        ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel,
        ?int $storeId = null
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface {
        if ($warrantyLabel === null || $warrantyLabel->getImageUrl()) {
            return $warrantyLabel;
        }

        return $this->configuration->isWarrantyLabelGeneratorDisabled($storeId) ? null : $warrantyLabel;
    }
}
