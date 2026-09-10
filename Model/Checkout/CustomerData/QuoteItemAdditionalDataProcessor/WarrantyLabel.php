<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Checkout\CustomerData\QuoteItemAdditionalDataProcessor;

class WarrantyLabel implements \MageSuite\QuoteAdditionalData\Api\QuoteItemAdditionalDataProcessorInterface
{
    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \MageSuite\Garan\Model\WarrantyLabel\DataMapper $warrantyLabelDataMapper,
        protected \MageSuite\Garan\Helper\Configuration $configuration
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->configuration->isEnabled();
    }

    public function execute(\Magento\Quote\Model\Quote\Item $item, array $itemData): array
    {
        $warrantyLabel = $this->warrantyLabelResolver->resolveForProduct($item->getProduct());

        if ($warrantyLabel === null) {
            return ['warranty_label' => null];
        }

        return ['warranty_label' => $this->warrantyLabelDataMapper->toArray($warrantyLabel)];
    }
}
