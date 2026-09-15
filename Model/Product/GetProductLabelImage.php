<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Product;

class GetProductLabelImage
{
    public function __construct(
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \MageSuite\Garan\Model\VoluntaryLabel\SvgRenderer $svgRenderer,
        protected \MageSuite\Garan\Helper\Configuration $configuration
    ) {
    }

    public function execute(int $productId): ?\Magento\Framework\DataObject
    {
        if (!$this->configuration->isEnabled() || !$this->configuration->isVisibleOnProductPage()) {
            return null;
        }

        $product = $this->getProduct($productId);

        if ($product === null) {
            return null;
        }

        $warrantyLabel = $this->warrantyLabelResolver->resolveForProduct($product);

        if ($warrantyLabel === null) {
            return null;
        }

        return $this->buildResult($product, $warrantyLabel);
    }

    protected function getProduct(int $productId): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        if (!$productId) {
            return null;
        }

        try {
            return $this->productRepository->getById($productId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            return null;
        }
    }

    protected function buildResult(
        \Magento\Catalog\Api\Data\ProductInterface $product,
        \MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel
    ): ?\Magento\Framework\DataObject {
        $imageUrl = $warrantyLabel->getImageUrl();

        if ($imageUrl) {
            return new \Magento\Framework\DataObject(['redirect_url' => $imageUrl]);
        }

        $svgContent = $this->svgRenderer->render($product, $warrantyLabel);

        if ($svgContent !== null) {
            return new \Magento\Framework\DataObject(['svg_content' => $svgContent]);
        }

        return null;
    }
}
