<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Checkout\Model\DefaultConfigProvider;

class FlattenWarrantyLabelExtensionAttributes
{
    public function __construct(
        protected \MageSuite\Garan\Model\WarrantyLabel\DataMapper $warrantyLabelDataMapper
    ) {
    }

    /**
     * DefaultConfigProvider::getQuoteItemData() builds quoteItemData via Quote\Item::toArray(),
     * which - unlike the quote-level handling a few lines above it in the same class - never unpacks
     * a quote item's extension_attributes into a plain array. The object AddWarrantyLabelToCartItems
     * attaches therefore survives inside quoteItemData only as a non-serializable instance and
     * json_encodes to "{}", so window.checkoutConfig.quoteItemData never carries warranty_label and
     * details-mixin.js has nothing to read. Replace it here with a plain array before the config is
     * serialized to the page.
     */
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

        $itemData['extension_attributes'] = ['warranty_label' => $this->warrantyLabelDataMapper->toArray($warrantyLabel)];

        return $itemData;
    }
}
