<?php

declare(strict_types=1);

namespace MageSuite\Garan\Block\Adminhtml\Rule\Edit;

class DeleteButton implements \Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface
{
    public function __construct(
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \Magento\Framework\App\RequestInterface $request
    ) {
    }

    public function getButtonData(): array
    {
        $ruleId = (int)$this->request->getParam('rule_id');

        if (!$ruleId) {
            return [];
        }

        $deleteUrl = $this->urlBuilder->getUrl('*/*/delete', ['rule_id' => $ruleId]);

        return [
            'label' => __('Delete'),
            'class' => 'delete',
            'on_click' => sprintf("deleteConfirm('%s', '%s')", __('Are you sure you want to delete this rule?'), $deleteUrl),
            'sort_order' => 20,
        ];
    }
}
