<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Product;

class Label implements \Magento\Framework\App\ActionInterface, \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \MageSuite\Garan\Model\Product\GetProductLabelImage $getProductLabelImage,
        protected \Magento\Framework\Controller\ResultFactory $resultFactory,
        protected \Magento\PageCache\Model\Config $pageCacheConfig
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
            $result = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT)
                ->setUrl((string) $labelImage->getRedirectUrl());

            return $this->applyCacheHeaders($result, $productId);
        }

        $result = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_RAW);
        $result->setHeader('Content-Type', 'image/svg+xml', true);
        $result->setContents((string) $labelImage->getSvgContent());

        return $this->applyCacheHeaders($result, $productId);
    }

    protected function applyCacheHeaders(
        \Magento\Framework\Controller\ResultInterface $result,
        int $productId
    ): \Magento\Framework\Controller\ResultInterface {
        $result->setHeader('X-Magento-Tags', \Magento\Catalog\Model\Product::CACHE_TAG . '_' . $productId, true);
        $result->setHeader('Cache-Control', 'public, max-age=' . $this->pageCacheConfig->getTtl(), true);

        return $result;
    }
}
