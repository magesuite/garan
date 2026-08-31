<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\ResourceModel;

class Rule extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('garan_rule', 'rule_id');
    }

    public function getRuleStoreIds(int $ruleId): array
    {
        $connection = $this->getConnection();

        $select = $connection->select()
            ->from(['grs' => $this->getTable('garan_rule_store')], 'store_id')
            ->where('grs.rule_id = :rule_id');

        return $connection->fetchCol($select, ['rule_id' => $ruleId]);
    }

    protected function _afterLoad(\Magento\Framework\Model\AbstractModel $object): self
    {
        $storeIds = $this->getRuleStoreIds((int)$object->getId());
        $object->setStoreIds($storeIds);

        return parent::_afterLoad($object);
    }

    protected function _afterSave(\Magento\Framework\Model\AbstractModel $object): self
    {
        $newStoreIds = $object->getStoreIds();

        if ($newStoreIds) {
            $ruleId = (int)$object->getId();
            $oldStoreIds = $this->getRuleStoreIds($ruleId);

            $table = $this->getTable('garan_rule_store');
            $connection = $this->getConnection();

            $storeIdsToDelete = array_diff($oldStoreIds, $newStoreIds);

            if ($storeIdsToDelete) {
                $connection->delete($table, [
                    'rule_id = ?' => $ruleId,
                    'store_id IN (?)' => $storeIdsToDelete,
                ]);
            }

            $storeIdsToInsert = array_diff($newStoreIds, $oldStoreIds);

            if ($storeIdsToInsert) {
                $rows = [];
                foreach ($storeIdsToInsert as $storeId) {
                    $rows[] = ['rule_id' => $ruleId, 'store_id' => (int)$storeId];
                }
                $connection->insertMultiple($table, $rows);
            }
        }

        return parent::_afterSave($object);
    }
}
