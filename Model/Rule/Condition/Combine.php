<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Rule\Condition;

class Combine extends \Magento\CatalogRule\Model\Rule\Condition\Combine
{
    public function getNewChildSelectOptions(): array
    {
        $productAttributes = $this->_productFactory->create()->loadAttributeOptions()->getAttributeOption();

        $valueAttributes = [];
        foreach ($productAttributes as $code => $label) {
            $valueAttributes[] = [
                'value' => 'MageSuite\Garan\Model\Rule\Condition\Product|' . $code,
                'label' => $label,
            ];
        }

        $conditions = [parent::getNewChildSelectOptions()[0]];

        $conditions = array_merge_recursive(
            $conditions,
            [
                [
                    'value' => \MageSuite\Garan\Model\Rule\Condition\Combine::class,
                    'label' => __('Conditions Combination'),
                ],
                ['label' => __('Product Attribute'), 'value' => $valueAttributes]
            ]
        );

        return $conditions;
    }
}
