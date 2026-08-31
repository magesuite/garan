<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Checkout\CustomerData\AbstractItem;

class AddWarrantyLabelToItemData
{
    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \MageSuite\Garan\Model\WarrantyLabel\DataMapper $warrantyLabelDataMapper,
        protected \MageSuite\Garan\Helper\Configuration $configuration
    ) {
    }

    public function afterGetItemData(
        \Magento\Checkout\CustomerData\AbstractItem $subject,
        array $result,
        \Magento\Quote\Model\Quote\Item $item
    ): array {
        if (!$this->configuration->isEnabled()) {
            return $result;
        }

        $warrantyLabel = $this->warrantyLabelResolver->resolveForProduct($item->getProduct());

        if ($warrantyLabel === null) {
            return $result;
        }

        $result['warranty_label'] = $this->warrantyLabelDataMapper->toArray($warrantyLabel);

        return $result;
    }
}
