<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Quote\Model\Quote\Item\ToOrderItem;

class SnapshotWarrantyLabel
{
    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot $orderItemSnapshot,
        protected \MageSuite\Garan\Helper\Configuration $configuration
    ) {}

    public function afterConvert(
        \Magento\Quote\Model\Quote\Item\ToOrderItem $subject,
        \Magento\Sales\Api\Data\OrderItemInterface $result,
        \Magento\Quote\Model\Quote\Item\AbstractItem $item,
        array $additional = []
    ): \Magento\Sales\Api\Data\OrderItemInterface {
        $storeId = (int)$item->getQuote()->getStoreId();

        if (!$this->configuration->isEnabled($storeId)) {
            return $result;
        }

        $warrantyLabel = $this->warrantyLabelResolver->resolveForProduct($item->getProduct(), $storeId);

        if ($warrantyLabel === null) {
            return $result;
        }

        $result->setData(
            \MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot::DATA_KEY,
            $this->orderItemSnapshot->build($warrantyLabel)
        );

        return $result;
    }
}
