<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Indexer\ProductLabel\Action;

class Rows
{
    public function __construct(
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        protected \MageSuite\Garan\Model\Indexer\ProductLabel\RuleMatcher $ruleMatcher,
        protected \MageSuite\Garan\Model\ResourceModel\ProductLabelIndex $index
    ) {
    }

    public function execute(array $productIds): void
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));

        if (empty($productIds)) {
            return;
        }

        $this->index->deleteByProductIds($productIds);

        // Seeded with an empty array so array_merge() below always has at least one argument,
        // even if the installation somehow has no stores.
        $rowsPerStore = [[]];

        foreach ($this->storeManager->getStores() as $store) {
            $rowsPerStore[] = $this->buildRowsForStore((int)$store->getId(), $productIds);
        }

        $this->index->insertRows(array_merge(...$rowsPerStore));
    }

    protected function buildRowsForStore(int $storeId, array $productIds): array
    {
        $rules = $this->ruleMatcher->getActiveRulesForStore($storeId);

        if (empty($rules)) {
            return [];
        }

        $productCollection = $this->productCollectionFactory->create();
        $productCollection->addStoreFilter($storeId);
        $productCollection->addFieldToFilter('entity_id', ['in' => $productIds]);
        $this->ruleMatcher->collectValidatedAttributes($rules, $productCollection);
        $this->ruleMatcher->preloadCategoryMemberships($productIds);

        $rows = [];

        foreach ($productCollection as $product) {
            $match = $this->ruleMatcher->match($rules, $product);

            if (!$match) {
                continue;
            }

            $rows[] = [
                'product_id' => (int)$product->getId(),
                'store_id' => $storeId,
                'label_type_id' => $match['label_type_id'],
                'rule_id' => $match['rule_id'],
            ];
        }

        return $rows;
    }
}
