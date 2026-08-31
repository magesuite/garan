<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Indexer\ProductLabel\Action;

class Full
{
    protected const BATCH_SIZE = 500;

    public function __construct(
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        protected \MageSuite\Garan\Model\Indexer\ProductLabel\RuleMatcher $ruleMatcher,
        protected \MageSuite\Garan\Model\ResourceModel\ProductLabelIndex $index
    ) {
    }

    /**
     * Rebuilds the whole index into the replica table and atomically switches it in, so readers
     * never see a partially-rebuilt index.
     *
     * @return int[] affected product ids
     */
    public function execute(): array
    {
        $this->index->prepareReplicaTable();

        $affectedProductIds = [];

        foreach ($this->storeManager->getStores() as $store) {
            foreach ($this->indexStore((int)$store->getId()) as $productId) {
                $affectedProductIds[$productId] = true;
            }
        }

        $this->index->switchReplicaTable();

        return array_map('intval', array_keys($affectedProductIds));
    }

    /**
     * Matches products against the store's active rules one page at a time and inserts each page
     * as soon as it's built, so a large catalog can't accumulate every matched row in memory before
     * the batching in insertReplicaRows() ever kicks in.
     *
     * @return int[] affected product ids
     */
    protected function indexStore(int $storeId): array
    {
        $rules = $this->ruleMatcher->getActiveRulesForStore($storeId);

        if (empty($rules)) {
            return [];
        }

        $productCollection = $this->productCollectionFactory->create();
        $productCollection->addStoreFilter($storeId);
        $productCollection->setPageSize(self::BATCH_SIZE);
        $this->ruleMatcher->collectValidatedAttributes($rules, $productCollection);

        $affectedProductIds = [];
        $lastPage = $productCollection->getLastPageNumber();

        for ($page = 1; $page <= $lastPage; $page++) {
            $productCollection->setCurPage($page);
            $rows = $this->buildRowsForPage($rules, $productCollection, $storeId);

            if ($rows) {
                $this->index->insertReplicaRows($rows);

                foreach ($rows as $row) {
                    $affectedProductIds[] = $row['product_id'];
                }
            }

            $productCollection->clear();
        }

        return $affectedProductIds;
    }

    /**
     * @return array<int, array{product_id: int, store_id: int, label_type_id: int, rule_id: int}>
     */
    protected function buildRowsForPage(
        array $rules,
        \Magento\Catalog\Model\ResourceModel\Product\Collection $productCollection,
        int $storeId
    ): array {
        $products = $productCollection->getItems();

        $this->ruleMatcher->preloadCategoryMemberships(array_map(
            static fn (\Magento\Catalog\Api\Data\ProductInterface $product): int => (int)$product->getId(),
            $products
        ));

        $rows = [];

        foreach ($products as $product) {
            $row = $this->buildMatchRow($rules, $product, $storeId);

            if ($row !== null) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    protected function buildMatchRow(
        array $rules,
        \Magento\Catalog\Api\Data\ProductInterface $product,
        int $storeId
    ): ?array {
        $match = $this->ruleMatcher->match($rules, $product);

        if (!$match) {
            return null;
        }

        return [
            'product_id' => (int)$product->getId(),
            'store_id' => $storeId,
            'label_type_id' => $match['label_type_id'],
            'rule_id' => $match['rule_id'],
        ];
    }
}
