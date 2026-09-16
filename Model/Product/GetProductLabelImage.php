<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Product;

class GetProductLabelImage
{
    public function __construct(
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \MageSuite\Garan\Model\VoluntaryLabel\SvgRenderer $svgRenderer,
        protected \MageSuite\Garan\Helper\Configuration $configuration,
        protected \Magento\Framework\DataObjectFactory $dataObjectFactory
    ) {
    }

    // Shared by the product page, cart and order confirmation email templates alike - each links to
    // garan/product/label independently of the others, so this must only respect the module's master
    // switch, not the "Show on Product Page" toggle, which controls the PDP block specifically.
    public function execute(int $productId): ?\Magento\Framework\DataObject
    {
        if (!$this->configuration->isEnabled()) {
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
            return $this->dataObjectFactory->create(['data' => ['redirect_url' => $imageUrl]]);
        }

        $svgContent = $this->svgRenderer->render($product, $warrantyLabel);

        if ($svgContent !== null) {
            return $this->dataObjectFactory->create(['data' => ['svg_content' => $svgContent]]);
        }

        return null;
    }
}
