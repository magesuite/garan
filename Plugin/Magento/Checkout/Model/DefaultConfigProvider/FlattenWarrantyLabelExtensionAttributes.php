<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Checkout\Model\DefaultConfigProvider;

class FlattenWarrantyLabelExtensionAttributes
{
    public function __construct(
        protected \MageSuite\Garan\Model\WarrantyLabel\DataMapper $warrantyLabelDataMapper
    ) {
    }

    public function afterGetConfig(\Magento\Checkout\Model\DefaultConfigProvider $subject, array $result): array
    {
        if (empty($result['quoteItemData']) || !is_array($result['quoteItemData'])) {
            return $result;
        }

        foreach ($result['quoteItemData'] as $index => $itemData) {
            $result['quoteItemData'][$index] = $this->flattenItemWarrantyLabel($itemData);
        }

        return $result;
    }

    protected function flattenItemWarrantyLabel(mixed $itemData): mixed
    {
        if (!is_array($itemData)) {
            return $itemData;
        }

        $extensionAttributes = $itemData['extension_attributes'] ?? null;

        if (!$extensionAttributes instanceof \Magento\Quote\Api\Data\CartItemExtensionInterface) {
            return $itemData;
        }

        $warrantyLabel = $extensionAttributes->getWarrantyLabel();

        if (!$warrantyLabel instanceof \MageSuite\Garan\Api\Data\WarrantyLabelInterface) {
            return $itemData;
        }

        $itemData['extension_attributes'] = array_replace(
            $extensionAttributes->__toArray(),
            ['warranty_label' => $this->warrantyLabelDataMapper->toArray($warrantyLabel)]
        );

        return $itemData;
    }
}
