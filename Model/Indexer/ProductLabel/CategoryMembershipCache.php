<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Indexer\ProductLabel;

class CategoryMembershipCache
{
    protected array $categoryIdsByProductId = [];

    public function __construct(
        protected \Magento\Catalog\Model\ResourceModel\Product $productResource,
        protected \Magento\Catalog\Model\ResourceModel\Category $categoryResource,
        protected \Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer $tableMaintainer,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @param int[] $productIds
     */
    public function preload(array $productIds): void
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));
        $this->categoryIdsByProductId = array_fill_keys($productIds, []);

        if (!$productIds) {
            return;
        }

        $unionTables = [$this->buildSelect($this->categoryResource->getCategoryProductTable(), $productIds)];

        foreach ($this->storeManager->getStores() as $store) {
            $unionTables[] = $this->buildSelect($this->tableMaintainer->getMainTable((int)$store->getId()), $productIds);
        }

        $connection = $this->productResource->getConnection();
        $unionSelect = new \Magento\Framework\DB\Sql\UnionExpression($unionTables, \Magento\Framework\DB\Select::SQL_UNION_ALL);

        foreach ($connection->fetchAll($unionSelect) as $row) {
            $this->categoryIdsByProductId[(int)$row['product_id']][] = (int)$row['category_id'];
        }
    }

    public function has(int $productId): bool
    {
        return array_key_exists($productId, $this->categoryIdsByProductId);
    }

    public function get(int $productId): array
    {
        return $this->categoryIdsByProductId[$productId] ?? [];
    }

    protected function buildSelect(string $tableName, array $productIds): \Magento\Framework\DB\Select
    {
        return $this->productResource->getConnection()->select()
            ->from($tableName, ['product_id', 'category_id'])
            ->where('product_id IN (?)', $productIds);
    }
}
