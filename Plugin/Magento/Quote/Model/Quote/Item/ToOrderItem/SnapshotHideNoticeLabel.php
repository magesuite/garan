<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Quote\Model\Quote\Item\ToOrderItem;

class SnapshotHideNoticeLabel
{
    public function __construct(
        protected \MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker $hiddenNoticeLabelChecker
    ) {
    }

    public function afterConvert(
        \Magento\Quote\Model\Quote\Item\ToOrderItem $subject,
        \Magento\Sales\Api\Data\OrderItemInterface $result,
        \Magento\Quote\Model\Quote\Item\AbstractItem $item,
        array $additional = []
    ): \Magento\Sales\Api\Data\OrderItemInterface {
        if (!$result instanceof \Magento\Sales\Model\Order\Item) {
            return $result;
        }

        $isHidden = $this->hiddenNoticeLabelChecker->isHiddenForProduct($item->getProduct());
        $productOptions = (array) $result->getProductOptions();
        $buyRequest = (array) ($productOptions[\MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker::BUY_REQUEST_OPTION] ?? []);

        if (!$isHidden && !array_key_exists(\MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker::ATTRIBUTE_CODE, $buyRequest)) {
            return $result;
        }

        $productOptions[\MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker::BUY_REQUEST_OPTION] = $this->updateBuyRequest($buyRequest, $isHidden);
        $result->setProductOptions($productOptions);

        return $result;
    }

    protected function updateBuyRequest(array $buyRequest, bool $isHidden): array
    {
        unset($buyRequest[\MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker::ATTRIBUTE_CODE]);

        if ($isHidden) {
            $buyRequest[\MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker::ATTRIBUTE_CODE] = 1;
        }

        return $buyRequest;
    }
}
