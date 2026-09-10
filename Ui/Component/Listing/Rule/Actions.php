<?php

declare(strict_types=1);

namespace MageSuite\Garan\Ui\Component\Listing\Rule;

class Actions extends \Magento\Ui\Component\Listing\Columns\Column
{
    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        foreach ($dataSource['data']['items'] as &$item) {
            $item[$this->getData('name')] = $this->getItemActions((int)$item['rule_id']);
        }

        return $dataSource;
    }

    protected function getItemActions(int $ruleId): array
    {
        return [
            'edit' => [
                'href' => $this->context->getUrl('garan/rule/edit', ['rule_id' => $ruleId]),
                'label' => __('Edit'),
            ],
            'delete' => [
                'href' => $this->context->getUrl('garan/rule/delete', ['rule_id' => $ruleId]),
                'label' => __('Delete'),
                'confirm' => [
                    'title' => __('Delete Rule'),
                    'message' => __('Are you sure you want to delete this rule?'),
                ],
            ],
        ];
    }
}
