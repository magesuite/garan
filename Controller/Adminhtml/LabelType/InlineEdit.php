<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\LabelType;

class InlineEdit extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Garan::label_type';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository,
        protected \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $resultJson = $this->resultJsonFactory->create();

        $postItems = $this->getRequest()->getParam('items', []);

        if (!$this->getRequest()->isPost() || !$postItems) {
            return $resultJson->setData([
                'messages' => [__('Please correct the data sent.')],
                'error' => true,
            ]);
        }

        $messagesPerItem = [[]];

        foreach (array_keys($postItems) as $labelTypeId) {
            $messagesPerItem[] = $this->updateLabelType((int)$labelTypeId, $postItems[$labelTypeId]);
        }

        $messages = array_merge(...$messagesPerItem);

        return $resultJson->setData(['messages' => $messages, 'error' => (bool)$messages]);
    }

    protected function updateLabelType(int $labelTypeId, array $data): array
    {
        try {
            $labelType = $this->labelTypeRepository->getById($labelTypeId);
            $labelType->addData($data);
            $this->labelTypeRepository->save($labelType);

            return [];
        } catch (\Exception $exception) {
            return [__('Row with id %1 was not updated: %2', $labelTypeId, $exception->getMessage())->render()];
        }
    }
}
