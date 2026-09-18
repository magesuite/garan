<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Config\Source;

class ProductAttributes implements \Magento\Framework\Data\OptionSourceInterface
{
    protected array $options = [];

    public function __construct(
        protected \Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory $collectionFactory
    ) {
    }

    public function toOptionArray(): array
    {
        if (!empty($this->options)) {
            return $this->options;
        }

        foreach ($this->collectionFactory->create() as $attribute) {
            $this->options[] = [
                'value' => $attribute->getAttributeCode(),
                'label' => sprintf(
                    '%s (%s)',
                    $attribute->getDefaultFrontendLabel(),
                    $attribute->getAttributeCode()
                ),
            ];
        }

        return $this->options;
    }
}
