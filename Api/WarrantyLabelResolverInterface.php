<?php

declare(strict_types=1);

namespace MageSuite\Garan\Api;

/**
 * @api
 */
interface WarrantyLabelResolverInterface
{
    /**
     * @param int $productId
     * @param int|null $storeId
     * @return \MageSuite\Garan\Api\Data\WarrantyLabelInterface|null
     */
    public function resolve(int $productId, ?int $storeId = null): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface;

    /**
     * @param \Magento\Catalog\Api\Data\ProductInterface $product
     * @param int|null $storeId
     * @return \MageSuite\Garan\Api\Data\WarrantyLabelInterface|null
     */
    public function resolveForProduct(
        \Magento\Catalog\Api\Data\ProductInterface $product,
        ?int $storeId = null
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface;

    /**
     * @param int $productId
     * @return void
     */
    public function forgetProduct(int $productId): void;
}
