<?php

declare(strict_types=1);

namespace MageSuite\Garan\ViewModel;

class WarrantyLabel implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot $orderItemSnapshot,
        protected \MageSuite\Garan\Helper\Configuration $configuration,
        protected \Magento\Framework\Registry $registry
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->configuration->isEnabled($storeId);
    }

    public function getCurrentProduct(): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        return $this->registry->registry('product');
    }

    public function getWarrantyLabelForProduct(
        int $productId,
        ?int $storeId = null
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface {
        if (!$this->isEnabled($storeId) || !$productId) {
            return null;
        }

        return $this->warrantyLabelResolver->resolve($productId, $storeId);
    }

    public function getWarrantyLabelForOrderItem(
        \Magento\Sales\Model\Order\Item $orderItem
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface {
        $storeId = (int)$orderItem->getOrder()->getStoreId();

        if (!$this->isEnabled($storeId)) {
            return null;
        }

        $snapshot = $this->orderItemSnapshot->read($orderItem);

        if ($snapshot !== null) {
            return $snapshot;
        }

        return $this->getWarrantyLabelForProduct((int)$orderItem->getProductId(), $storeId);
    }
}
