<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\ResourceModel;

class ProductLabelIndex
{
    public const TABLE_NAME = 'garan_product_label_index';

    public function __construct(
        protected \Magento\Framework\App\ResourceConnection $resourceConnection,
        protected \Magento\Catalog\Model\ResourceModel\Indexer\ActiveTableSwitcher $activeTableSwitcher
    ) {
    }

    public function getLabelTypeId(int $productId, int $storeId): ?int
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(), ['label_type_id'])
            ->where('product_id = ?', $productId)
            ->where('store_id = ?', $storeId);

        $result = $this->getConnection()->fetchOne($select);

        return $result !== false ? (int)$result : null;
    }

    public function insertRows(array $rows): void
    {
        $this->insertRowsInto($this->getTable(), $rows);
    }

    public function insertReplicaRows(array $rows): void
    {
        $this->insertRowsInto($this->getReplicaTable(), $rows);
    }

    public function deleteByProductIds(array $productIds): void
    {
        if (empty($productIds)) {
            return;
        }

        $this->getConnection()->delete($this->getTable(), ['product_id IN (?)' => $productIds]);
    }

    public function prepareReplicaTable(): void
    {
        $this->getConnection()->truncateTable($this->getReplicaTable());
    }

    public function switchReplicaTable(): void
    {
        $this->activeTableSwitcher->switchTable($this->getConnection(), [$this->getTable()]);
    }

    protected function insertRowsInto(string $table, array $rows): void
    {
        if (empty($rows)) {
            return;
        }

        $this->getConnection()->insertOnDuplicate($table, $rows, ['label_type_id', 'rule_id']);
    }

    protected function getConnection(): \Magento\Framework\DB\Adapter\AdapterInterface
    {
        return $this->resourceConnection->getConnection();
    }

    protected function getTable(): string
    {
        return $this->resourceConnection->getTableName(self::TABLE_NAME);
    }

    protected function getReplicaTable(): string
    {
        return $this->activeTableSwitcher->getAdditionalTableName($this->getTable());
    }
}
