<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\LabelType;

class Edit extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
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
        $labelTypeId = (int)$this->getRequest()->getParam('label_type_id');

        try {
            $labelType = $this->labelTypeRepository->getById($labelTypeId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Label type does not exist.'));
        }

        $resultPage = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_PAGE);
        $resultPage->setActiveMenu('MageSuite_Garan::label_type');
        $resultPage->getConfig()->getTitle()->prepend(__('Edit Warranty Label Type "%1"', $labelType->getCode()));

        return $resultPage;
    }
}
