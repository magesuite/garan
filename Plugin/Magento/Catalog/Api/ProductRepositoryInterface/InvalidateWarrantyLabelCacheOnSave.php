<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Catalog\Api\ProductRepositoryInterface;

class InvalidateWarrantyLabelCacheOnSave
{
    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \MageSuite\Garan\Model\Indexer\ReindexProductLabelRow $reindexProductLabelRow
    ) {
    }

    public function afterSave(
        \Magento\Catalog\Api\ProductRepositoryInterface $subject,
        \Magento\Catalog\Api\Data\ProductInterface $result,
        \Magento\Catalog\Api\Data\ProductInterface $product,
        bool $saveOptions = false
    ): \Magento\Catalog\Api\Data\ProductInterface {
        $productId = (int)$result->getId();

        if (!$productId) {
            return $result;
        }

        $this->warrantyLabelResolver->forgetProduct($productId);
        $this->reindexProductLabelRow->execute($productId);

        return $result;
    }
}
