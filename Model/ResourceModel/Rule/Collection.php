<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\ResourceModel\Rule;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    protected $_idFieldName = 'rule_id'; // phpcs:ignore

    protected function _construct(): void
    {
        $this->_init(\MageSuite\Garan\Model\Rule::class, \MageSuite\Garan\Model\ResourceModel\Rule::class);

        $this->_map['fields']['store'] = 'store_table.store_id';
    }

    protected function _afterLoad(): self
    {
        $ruleIds = $this->getColumnValues($this->_idFieldName);

        if (empty($ruleIds)) {
            return parent::_afterLoad();
        }

        $connection = $this->getConnection();
        $select = $connection->select()
            ->from(['rule_to_store' => $this->getTable('garan_rule_store')])
            ->where('rule_to_store.' . $this->_idFieldName . ' IN (?)', $ruleIds);

        $result = $connection->fetchAll($select);

        if (!$result) {
            return parent::_afterLoad();
        }

        $ruleToStores = [];
        foreach ($result as $storeData) {
            $ruleToStores[$storeData[$this->_idFieldName]][] = $storeData['store_id'];
        }

        foreach ($this as $rule) {
            $ruleId = $rule->getData($this->_idFieldName);

            if (!isset($ruleToStores[$ruleId])) {
                continue;
            }

            $rule->setData('store_id', $ruleToStores[$ruleId]);
        }

        return parent::_afterLoad();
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

        // A rule linked to store_id 0 ("All Store Views") must still match a lookup for any real
        // store, same convention as Magento\Cms\Model\ResourceModel\AbstractCollection::performAddStoreFilter().
        $store[] = \Magento\Store\Model\Store::DEFAULT_STORE_ID;

        $this->addFilter('store', ['in' => $store], 'public');

        return $this;
    }

    public function addIsActiveFilter(): self
    {
        $this->addFieldToFilter('is_active', 1);

        return $this;
    }

    public function addSortOrderSort(): self
    {
        $this->setOrder('sort_order', self::SORT_ORDER_ASC);

        return $this;
    }

    protected function _renderFiltersBefore(): void
    {
        if ($this->getFilter('store')) {
            $this->getSelect()->join(
                ['store_table' => $this->getTable('garan_rule_store')],
                'main_table.rule_id = store_table.rule_id',
                []
            )->group('main_table.rule_id');
        }

        parent::_renderFiltersBefore();
    }
}
