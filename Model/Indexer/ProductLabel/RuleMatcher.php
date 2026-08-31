<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Indexer\ProductLabel;

class RuleMatcher
{
    public function __construct(
        protected \MageSuite\Garan\Model\ResourceModel\Rule\CollectionFactory $ruleCollectionFactory,
        protected \MageSuite\Garan\Model\Indexer\ProductLabel\CategoryMembershipCache $categoryMembershipCache
    ) {
    }

    /**
     * @return \MageSuite\Garan\Model\Rule[]
     */
    public function getActiveRulesForStore(int $storeId): array
    {
        $collection = $this->ruleCollectionFactory->create();
        $collection->addIsActiveFilter();
        $collection->addFieldToFilter('store_id', [$storeId]);
        $collection->addSortOrderSort();

        return array_values($collection->getItems());
    }

    /**
     * @param \MageSuite\Garan\Model\Rule[] $rules already sorted by priority - first match wins
     * @return array{rule_id: int, label_type_id: int}|null
     */
    public function match(array $rules, \Magento\Catalog\Api\Data\ProductInterface $product): ?array
    {
        foreach ($rules as $rule) {
            if ($rule->validate($product)) {
                return ['rule_id' => (int)$rule->getId(), 'label_type_id' => (int)$rule->getLabelTypeId()];
            }
        }

        return null;
    }

    /**
     * @param int[] $productIds
     */
    public function preloadCategoryMemberships(array $productIds): void
    {
        $this->categoryMembershipCache->preload($productIds);
    }

    /**
     * @param \MageSuite\Garan\Model\Rule[] $rules
     */
    public function collectValidatedAttributes(
        array $rules,
        \Magento\Catalog\Model\ResourceModel\Product\Collection $productCollection
    ): void {
        foreach ($rules as $rule) {
            $rule->getConditions()->collectValidatedAttributes($productCollection);
        }
    }
}
