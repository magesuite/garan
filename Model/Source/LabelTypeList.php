<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Source;

class LabelTypeList implements \Magento\Framework\Option\ArrayInterface
{
    public function __construct(
        protected \MageSuite\Garan\Model\ResourceModel\LabelType\CollectionFactory $collectionFactory
    ) {
    }

    public function toOptionArray(): array
    {
        $collection = $this->collectionFactory->create();
        $collection->setOrder('sort_order', \Magento\Framework\Data\Collection::SORT_ORDER_ASC);

        $options = [];
        foreach ($collection as $labelType) {
            $options[] = [
                'value' => $labelType->getId(),
                'label' => sprintf('%s: %s', $labelType->getCode(), $labelType->getTitle()),
            ];
        }

        return $options;
    }
}
