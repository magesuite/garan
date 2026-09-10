<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\LabelType;

class Upload extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Garan::label_type';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Garan\Model\LabelType\ImageUploader $imageUploader,
        protected \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $resultJson = $this->resultJsonFactory->create();

        try {
            $result = $this->imageUploader->upload('image');
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            $result = ['error' => $exception->getMessage(), 'errorcode' => 0];
        }

        return $resultJson->setData($result);
    }
}
