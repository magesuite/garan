<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Catalog\Model\ResourceModel\Product;

class InvalidateWarrantyLabelCacheOnSave
{
    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \MageSuite\Garan\Model\Indexer\ReindexProductLabelRow $reindexProductLabelRow
    ) {
    }

    public function afterSave(
        \Magento\Catalog\Model\ResourceModel\Product $subject,
        \Magento\Catalog\Model\ResourceModel\Product $result,
        \Magento\Framework\Model\AbstractModel $object
    ): \Magento\Catalog\Model\ResourceModel\Product {
        $productId = (int)$object->getId();

        if (!$productId) {
            return $result;
        }

        $this->warrantyLabelResolver->forgetProduct($productId);
        $this->reindexProductLabelRow->execute($productId);

        return $result;
    }
}
