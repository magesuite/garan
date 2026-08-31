<?php

declare(strict_types=1);

namespace MageSuite\Garan\Ui\Component\Listing\LabelType;

class Actions extends \Magento\Ui\Component\Listing\Columns\Column
{
    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        foreach ($dataSource['data']['items'] as &$item) {
            $item[$this->getData('name')] = $this->getItemActions((int)$item['label_type_id']);
        }

        return $dataSource;
    }

    protected function getItemActions(int $labelTypeId): array
    {
        return [
            'edit' => [
                'href' => $this->context->getUrl('garan/labeltype/edit', ['label_type_id' => $labelTypeId]),
                'label' => __('Edit'),
            ],
            'delete' => [
                'href' => $this->context->getUrl('garan/labeltype/delete', ['label_type_id' => $labelTypeId]),
                'label' => __('Delete'),
                'confirm' => [
                    'title' => __('Delete Label Type'),
                    'message' => __('Are you sure you want to delete this label type?'),
                ],
            ],
        ];
    }
}
