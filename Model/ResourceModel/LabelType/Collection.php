<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\ResourceModel\LabelType;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    protected $_idFieldName = 'label_type_id'; // phpcs:ignore

    protected function _construct(): void
    {
        $this->_init(\MageSuite\Garan\Model\LabelType::class, \MageSuite\Garan\Model\ResourceModel\LabelType::class);

        $this->_map['fields']['store'] = 'store_table.store_id';
    }

    protected function _afterLoad(): self
    {
        $labelTypeIds = $this->getColumnValues($this->_idFieldName);

        if (empty($labelTypeIds)) {
            return parent::_afterLoad();
        }

        $rowsByLabelTypeId = $this->fetchStoreContentRows($labelTypeIds);

        foreach ($this as $labelType) {
            $this->hydrateStoreContent($labelType, $rowsByLabelTypeId);
        }

        return parent::_afterLoad();
    }

    protected function fetchStoreContentRows(array $labelTypeIds): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable('garan_label_type_store'))
            ->where($this->_idFieldName . ' IN (?)', $labelTypeIds);

        $rowsByLabelTypeId = [];

        foreach ($this->getConnection()->fetchAll($select) as $row) {
            $rowsByLabelTypeId[(int)$row[$this->_idFieldName]][] = $row;
        }

        return $rowsByLabelTypeId;
    }

    protected function hydrateStoreContent(\MageSuite\Garan\Model\LabelType $labelType, array $rowsByLabelTypeId): void
    {
        $rows = $rowsByLabelTypeId[(int)$labelType->getData($this->_idFieldName)] ?? [];
        $storeIds = array_map(static fn (array $row) => $row['store_id'], $rows);

        $labelType->setStoreIds($storeIds ?: [\Magento\Store\Model\Store::DEFAULT_STORE_ID]);
        $labelType->setStoreContent($this->buildStoreContentRows($rows));

        $content = $this->pickDefaultContentRow($rows);
        $labelType->setTitle((string)($content['title'] ?? ''));
        $labelType->setImage($content['image'] ?? null);
        $labelType->setUrl($content['url'] ?? null);
    }

    protected function buildStoreContentRows(array $rows): array
    {
        return array_map(static fn (array $row): array => [
            'store_id' => $row['store_id'],
            'title' => (string)$row['title'],
            'url' => $row['url'] ?? null,
        ], $rows);
    }

    protected function pickDefaultContentRow(array $rows): ?array
    {
        foreach ($rows as $row) {
            if ((int)$row['store_id'] === \Magento\Store\Model\Store::DEFAULT_STORE_ID) {
                return $row;
            }
        }

        return $rows[0] ?? null;
    }

    public function addFieldToFilter(mixed $field, mixed $condition = null): self
    {
        if ($field === 'store_id') {
            return $this->addStoreFilter($condition);
        }

        return parent::addFieldToFilter($field, $condition);
    }

    protected function addStoreFilter(mixed $store): self
    {
        if ($store instanceof \Magento\Store\Model\Store) {
            $store = [$store->getId()];
        }

        if (!is_array($store)) {
            $store = [$store];
        }

        $store[] = \Magento\Store\Model\Store::DEFAULT_STORE_ID;

        $this->addFilter('store', ['in' => $store], 'public');

        return $this;
    }

    protected function _renderFiltersBefore(): void
    {
        if ($this->getFilter('store')) {
            $this->getSelect()->join(
                ['store_table' => $this->getTable('garan_label_type_store')],
                'main_table.label_type_id = store_table.label_type_id',
                []
            )->group('main_table.label_type_id');
        }

        parent::_renderFiltersBefore();
    }
}
