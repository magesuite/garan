<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Product;

class Label implements \Magento\Framework\App\ActionInterface, \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \MageSuite\Garan\Model\Product\GetProductLabelImage $getProductLabelImage,
        protected \Magento\Framework\Controller\ResultFactory $resultFactory
    ) {
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $productId = (int) $this->request->getParam('id');
        $labelImage = $this->getProductLabelImage->execute($productId);
        if ($labelImage === null) {
            return $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_JSON)
                ->setHttpResponseCode(404);
        }

        if ($labelImage->getRedirectUrl()) {
            return $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT)
                ->setUrl((string) $labelImage->getRedirectUrl());
        }

        $result = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_RAW);
        $result->setHeader('Content-Type', 'image/svg+xml', true);
        $result->setContents((string) $labelImage->getSvgContent());

        return $result;
    }
}
