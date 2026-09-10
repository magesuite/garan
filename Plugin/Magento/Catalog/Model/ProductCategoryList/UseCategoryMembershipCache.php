<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Catalog\Model\ProductCategoryList;

class UseCategoryMembershipCache
{
    public function __construct(
        protected \MageSuite\Garan\Model\Indexer\ProductLabel\CategoryMembershipCache $categoryMembershipCache
    ) {
    }

    public function aroundGetCategoryIds(
        \Magento\Catalog\Model\ProductCategoryList $subject,
        callable $proceed,
        $productId
    ): array {
        $productId = (int)$productId;

        if ($this->categoryMembershipCache->has($productId)) {
            return $this->categoryMembershipCache->get($productId);
        }

        return $proceed($productId);
    }
}
