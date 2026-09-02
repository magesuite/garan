<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\LabelType;

class NewAction extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Garan::label_type';

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $resultPage = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_PAGE);
        $resultPage->setActiveMenu('MageSuite_Garan::label_type');
        $resultPage->getConfig()->getTitle()->prepend(__('New Warranty Label Type'));

        return $resultPage;
    }
}
