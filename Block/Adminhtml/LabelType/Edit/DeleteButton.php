<?php

declare(strict_types=1);

namespace MageSuite\Garan\Block\Adminhtml\LabelType\Edit;

class DeleteButton implements \Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface
{
    public function __construct(
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \Magento\Framework\App\RequestInterface $request
    ) {
    }

    public function getButtonData(): array
    {
        $labelTypeId = (int)$this->request->getParam('label_type_id');

        if (!$labelTypeId) {
            return [];
        }

        $deleteUrl = $this->urlBuilder->getUrl('*/*/delete', ['label_type_id' => $labelTypeId]);

        return [
            'label' => __('Delete'),
            'class' => 'delete',
            'on_click' => sprintf("deleteConfirm('%s', '%s')", __('Are you sure you want to delete this label type?'), $deleteUrl),
            'sort_order' => 20,
        ];
    }
}
