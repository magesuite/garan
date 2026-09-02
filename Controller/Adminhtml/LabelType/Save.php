<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\LabelType;

class Save extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Garan::label_type';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory,
        protected \MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository,
        protected \MageSuite\Garan\Model\LabelType\RequestDataMapper $requestDataMapper
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPostValue();

        try {
            $labelType = $this->loadLabelType((int)($data['label_type_id'] ?? 0));
            $this->requestDataMapper->populate($data, $labelType);
            $this->labelTypeRepository->save($labelType);

            $this->messageManager->addSuccessMessage(__('Warranty label type was saved.'));

            return $resultRedirect->setPath('*/*/edit', ['label_type_id' => $labelType->getId()]);
        } catch (\Exception $exception) {
            $this->messageManager->addErrorMessage(
                __('There was an error while saving the label type: %1', $exception->getMessage())
            );

            return $resultRedirect->setPath('*/*/new');
        }
    }

    protected function loadLabelType(int $labelTypeId): \MageSuite\Garan\Api\Data\LabelTypeInterface
    {
        if (!$labelTypeId) {
            return $this->labelTypeFactory->create();
        }

        return $this->labelTypeRepository->getById($labelTypeId);
    }
}
