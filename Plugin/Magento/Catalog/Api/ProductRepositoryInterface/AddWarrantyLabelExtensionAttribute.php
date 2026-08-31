<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Catalog\Api\ProductRepositoryInterface;

class AddWarrantyLabelExtensionAttribute
{
    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \Magento\Catalog\Api\Data\ProductExtensionFactory $productExtensionFactory,
        protected \MageSuite\Garan\Helper\Configuration $configuration
    ) {
    }

    /**
     * Only get()/getById() are covered - not getList(), which can return a large result set and would
     * turn one extension-attribute lookup into an unbounded number of per-product resolver calls.
     */
    public function afterGet(
        \Magento\Catalog\Api\ProductRepositoryInterface $subject,
        \Magento\Catalog\Api\Data\ProductInterface $product,
        string $sku,
        bool $editMode = false,
        ?int $storeId = null
    ): \Magento\Catalog\Api\Data\ProductInterface {
        return $this->addWarrantyLabel($product, $storeId);
    }

    public function afterGetById(
        \Magento\Catalog\Api\ProductRepositoryInterface $subject,
        \Magento\Catalog\Api\Data\ProductInterface $product,
        int $productId,
        bool $editMode = false,
        ?int $storeId = null
    ): \Magento\Catalog\Api\Data\ProductInterface {
        return $this->addWarrantyLabel($product, $storeId);
    }

    protected function addWarrantyLabel(
        \Magento\Catalog\Api\Data\ProductInterface $product,
        ?int $storeId
    ): \Magento\Catalog\Api\Data\ProductInterface {
        if (!$this->configuration->isEnabled($storeId) || !$product->getId()) {
            return $product;
        }

        $warrantyLabel = $this->warrantyLabelResolver->resolveForProduct($product, $storeId);

        if ($warrantyLabel === null) {
            return $product;
        }

        $extensionAttributes = $product->getExtensionAttributes() ?? $this->productExtensionFactory->create();
        $extensionAttributes->setWarrantyLabel($warrantyLabel);
        $product->setExtensionAttributes($extensionAttributes);

        return $product;
    }
}
