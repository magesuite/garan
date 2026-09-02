<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\ResourceModel;

class LabelType extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('garan_label_type', 'label_type_id');
    }

    public function getStoreIds(int $labelTypeId): array
    {
        $connection = $this->getConnection();

        $select = $connection->select()
            ->from(['gltsm' => $this->getTable('garan_label_type_store')], 'store_id')
            ->where('gltsm.label_type_id = :label_type_id');

        return $connection->fetchCol($select, ['label_type_id' => $labelTypeId]);
    }

    public function getContentForStore(int $labelTypeId, int $storeId): array
    {
        $connection = $this->getConnection();

        $select = $connection->select()
            ->from($this->getTable('garan_label_type_store'), ['title', 'image', 'url'])
            ->where('label_type_id = :label_type_id')
            ->where('store_id IN (?)', [$storeId, \Magento\Store\Model\Store::DEFAULT_STORE_ID])
            ->order('store_id DESC')
            ->limit(1);

        $row = $connection->fetchRow($select, ['label_type_id' => $labelTypeId]);

        if (!$row) {
            return ['title' => null, 'image' => null, 'url' => null];
        }

        return ['title' => $row['title'], 'image' => $row['image'], 'url' => $row['url']];
    }

    public function getStoreContentRows(int $labelTypeId): array
    {
        $connection = $this->getConnection();

        $select = $connection->select()
            ->from($this->getTable('garan_label_type_store'), ['store_id', 'title', 'url'])
            ->where('label_type_id = :label_type_id');

        $rows = $connection->fetchAll($select, ['label_type_id' => $labelTypeId]);

        return array_map(static fn (array $row): array => [
            'store_id' => (int)$row['store_id'],
            'title' => (string)$row['title'],
            'url' => $row['url'] ?? null,
        ], $rows);
    }

    protected function _afterLoad(\Magento\Framework\Model\AbstractModel $object): self
    {
        $labelTypeId = (int)$object->getId();

        if ($labelTypeId) {
            $storeContentRows = $this->getStoreContentRows($labelTypeId);
            $storeIds = array_column($storeContentRows, 'store_id');

            $object->setStoreIds($storeIds ?: [\Magento\Store\Model\Store::DEFAULT_STORE_ID]);
            $object->setStoreContent($storeContentRows);

            $requestedStoreId = $this->resolveRequestedStoreId($object);
            $content = $this->getContentForStore($labelTypeId, $requestedStoreId);
            $object->setTitle((string)$content['title']);
            $object->setImage($content['image']);
            $object->setUrl($content['url']);

            $object->setOrigData('title', (string)$content['title']);
            $object->setOrigData('url', $content['url']);
        }

        return parent::_afterLoad($object);
    }

    protected function _afterSave(\Magento\Framework\Model\AbstractModel $object): self
    {
        if ($object->hasData('store_content')) {
            $rows = $this->mergeFlattenedFieldsIntoTargetRow($object, (array)$object->getData('store_content'));

            $this->saveStoreContentRows((int)$object->getId(), $rows, $object->getImage());

            return parent::_afterSave($object);
        }

        $targetStoreIds = $object->getStoreIds() ?: [\Magento\Store\Model\Store::DEFAULT_STORE_ID];

        $this->saveStoreContent((int)$object->getId(), $targetStoreIds, [
            'title' => (string)$object->getTitle(),
            'image' => $object->getImage(),
            'url' => $object->getUrl(),
        ]);

        return parent::_afterSave($object);
    }

    protected function mergeFlattenedFieldsIntoTargetRow(\Magento\Framework\Model\AbstractModel $object, array $rows): array
    {
        if (!$object->dataHasChangedFor('title') && !$object->dataHasChangedFor('url')) {
            return $rows;
        }

        $requestedStoreId = $this->resolveRequestedStoreId($object);
        $targetRow = [
            'store_id' => $requestedStoreId,
            'title' => (string)$object->getTitle(),
            'url' => $object->getUrl(),
        ];

        $matched = false;

        foreach ($rows as $index => $row) {
            if ((int)($row['store_id'] ?? null) === $requestedStoreId) {
                $rows[$index] = $targetRow;
                $matched = true;
            }
        }

        if (!$matched) {
            $rows[] = $targetRow;
        }

        return $rows;
    }

    protected function resolveRequestedStoreId(\Magento\Framework\Model\AbstractModel $object): int
    {
        return $object->hasData('store_id') && is_scalar($object->getData('store_id'))
            ? (int)$object->getData('store_id')
            : \Magento\Store\Model\Store::DEFAULT_STORE_ID;
    }

    protected function saveStoreContent(int $labelTypeId, array $storeIds, array $content): void
    {
        $rows = [];

        foreach ($storeIds as $storeId) {
            $rows[] = [
                'label_type_id' => $labelTypeId,
                'store_id' => (int)$storeId,
                'title' => $content['title'],
                'image' => $content['image'],
                'url' => $content['url'],
            ];
        }

        $this->persistStoreContentRows($labelTypeId, $rows);
    }

    protected function saveStoreContentRows(int $labelTypeId, array $rows, ?string $image): void
    {
        $normalizedRows = [];

        foreach ($rows as $row) {
            if (!isset($row['store_id'])) {
                continue;
            }

            $storeId = (int)$row['store_id'];

            $normalizedRows[$storeId] = [
                'label_type_id' => $labelTypeId,
                'store_id' => $storeId,
                'title' => (string)($row['title'] ?? ''),
                'image' => $image,
                'url' => $row['url'] ?? null,
            ];
        }

        $this->persistStoreContentRows($labelTypeId, array_values($normalizedRows));
    }

    protected function persistStoreContentRows(int $labelTypeId, array $rows): void
    {
        $connection = $this->getConnection();
        $table = $this->getTable('garan_label_type_store');

        $newStoreIds = array_column($rows, 'store_id');
        $existingStoreIds = $this->getStoreIds($labelTypeId);

        $storesToRemove = array_diff($existingStoreIds, $newStoreIds, [\Magento\Store\Model\Store::DEFAULT_STORE_ID]);

        if ($storesToRemove) {
            $connection->delete($table, [
                'label_type_id = ?' => $labelTypeId,
                'store_id IN (?)' => $storesToRemove,
            ]);
        }

        if ($rows) {
            $connection->insertOnDuplicate($table, $rows, ['title', 'image', 'url']);
        }
    }
}
