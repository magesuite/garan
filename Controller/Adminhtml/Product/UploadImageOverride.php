<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\Product;

class UploadImageOverride extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Catalog::products';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Garan\Model\Product\ImageOverrideUploader $imageOverrideUploader,
        protected \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $resultJson = $this->resultJsonFactory->create();

        $fileId = (string)$this->getRequest()->getParam(
            'param_name',
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE
        );

        try {
            $result = $this->imageOverrideUploader->upload($fileId);
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            $result = ['error' => $exception->getMessage(), 'errorcode' => 0];
        }

        return $resultJson->setData($result);
    }
}
