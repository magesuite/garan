<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Catalog\Api\ProductRepositoryInterface;

class InvalidateWarrantyLabelCacheOnSave
{
    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver
    ) {
    }

    /**
     * A product commonly gets loaded (and, via AddWarrantyLabelExtensionAttribute, its warranty
     * label resolved and cached) before it is edited and saved in the same request - drop that
     * cached resolution here so the next read reflects what was just saved.
     */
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
