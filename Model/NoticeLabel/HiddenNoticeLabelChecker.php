<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\NoticeLabel;

class HiddenNoticeLabelChecker
{
    public const string ATTRIBUTE_CODE = 'hide_notice_label';
    public const string BUY_REQUEST_OPTION = 'info_buyRequest';

    public function isHiddenForProduct(?\Magento\Catalog\Api\Data\ProductInterface $product): bool
    {
        return $product !== null && (bool) $product->getData(self::ATTRIBUTE_CODE);
    }

    public function isHiddenForQuote(\Magento\Quote\Model\Quote $quote): bool
    {
        $quoteItems = $quote->getAllVisibleItems();

        if ($quoteItems === []) {
            return false;
        }

        foreach ($quoteItems as $quoteItem) {
            if (!$this->isHiddenForProduct($quoteItem->getProduct())) {
                return false;
            }
        }

        return true;
    }

    public function isHiddenForOrder(\Magento\Sales\Model\Order $order): bool
    {
        $orderItems = $order->getAllVisibleItems();

        if ($orderItems === []) {
            return false;
        }

        foreach ($orderItems as $orderItem) {
            if (!$this->isHiddenForOrderItem($orderItem)) {
                return false;
            }
        }

        return true;
    }

    protected function isHiddenForOrderItem(\Magento\Sales\Model\Order\Item $orderItem): bool
    {
        $buyRequest = (array) $orderItem->getProductOptionByCode(self::BUY_REQUEST_OPTION);

        return !empty($buyRequest[self::ATTRIBUTE_CODE]);
    }
}
