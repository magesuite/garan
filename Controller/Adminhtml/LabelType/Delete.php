<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\LabelType;

class Delete extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Garan::label_type';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $labelTypeId = (int)$this->getRequest()->getParam('label_type_id');

        try {
            $this->labelTypeRepository->deleteById($labelTypeId);
            $this->messageManager->addSuccessMessage(__('Warranty label type was deleted.'));
        } catch (\Exception $exception) {
            $this->messageManager->addErrorMessage(
                __('There was an error while deleting the label type: %1', $exception->getMessage())
            );
        }

        return $resultRedirect->setPath('*/*/index');
    }
}
