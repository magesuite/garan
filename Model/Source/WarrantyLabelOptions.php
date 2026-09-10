<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Source;

class WarrantyLabelOptions extends \Magento\Eav\Model\Entity\Attribute\Source\AbstractSource
{
    public function __construct(
        protected \MageSuite\Garan\Model\ResourceModel\LabelType\CollectionFactory $collectionFactory
    ) {
    }

    public function getAllOptions(): array
    {
        if ($this->_options === null) {
            $this->_options = $this->loadOptions();
        }

        return $this->_options;
    }

    protected function loadOptions(): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('is_active', 1);
        $collection->setOrder('sort_order', \Magento\Framework\Data\Collection::SORT_ORDER_ASC);

        $options = [['value' => '', 'label' => __('-- Please Select --')]];

        foreach ($collection as $labelType) {
            $options[] = [
                'value' => $labelType->getId(),
                'label' => sprintf('%s: %s', $labelType->getCode(), $labelType->getTitle()),
            ];
        }

        return $options;
    }
}
