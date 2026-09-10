<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Source;

class LabelTypeCategory implements \Magento\Framework\Option\ArrayInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => \MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY, 'label' => __('Statutory')],
            ['value' => \MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_VOLUNTARY, 'label' => __('Voluntary')],
        ];
    }
}
