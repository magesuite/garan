<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Product;

class AttributeValueResolver
{
    protected const array TEXT_SOURCE_INPUT_TYPES = ['select', 'multiselect'];

    public function __construct(
        protected \Magento\Eav\Model\Config $eavConfig
    ) {
    }

    public function resolve(\Magento\Catalog\Api\Data\ProductInterface $product, string $attributeCode): ?string
    {
        if ($attributeCode === '') {
            return null;
        }

        $attribute = $this->getAttribute($attributeCode);

        if ($attribute === null) {
            return null;
        }

        if (in_array($attribute->getFrontendInput(), self::TEXT_SOURCE_INPUT_TYPES, true)) {
            return $this->resolveOptionText($product, $attributeCode);
        }

        $value = $product->getData($attributeCode);

        return $value !== null ? (string)$value : null;
    }

    protected function getAttribute(string $attributeCode): ?\Magento\Catalog\Model\ResourceModel\Eav\Attribute
    {
        $attribute = $this->eavConfig->getAttribute(\Magento\Catalog\Model\Product::ENTITY, $attributeCode);

        return $attribute->getAttributeId() ? $attribute : null;
    }

    protected function resolveOptionText(\Magento\Catalog\Api\Data\ProductInterface $product, string $attributeCode): ?string
    {
        $text = $product->getAttributeText($attributeCode);

        if (is_array($text)) {
            return implode(', ', array_filter($text));
        }

        return $text !== false && $text !== null ? (string)$text : null;
    }
}
