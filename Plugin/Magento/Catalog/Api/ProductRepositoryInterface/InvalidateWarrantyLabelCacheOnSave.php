<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Catalog\Api\ProductRepositoryInterface;

class InvalidateWarrantyLabelCacheOnSave
{
    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver
    ) {
    }

    public function afterSave(
        \Magento\Catalog\Api\ProductRepositoryInterface $subject,
        \Magento\Catalog\Api\Data\ProductInterface $result,
        \Magento\Catalog\Api\Data\ProductInterface $product,
        bool $saveOptions = false
    ): \Magento\Catalog\Api\Data\ProductInterface {
        if ($result->getId()) {
            $this->warrantyLabelResolver->forgetProduct((int)$result->getId());
        }

        return $result;
    }
}
