<?php

declare(strict_types=1);

namespace MageSuite\Garan\Block\Email;

class NoticeLabel extends \Magento\Framework\View\Element\Template
{
    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        protected \Magento\Sales\Api\OrderRepositoryInterface $orderRepository,
        protected \MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker $hiddenNoticeLabelChecker,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getOrderStoreId(): ?int
    {
        $order = $this->getOrder();

        return $order === null ? null : (int) $order->getStoreId();
    }

    public function isNoticeLabelHiddenForOrder(): bool
    {
        $order = $this->getOrder();

        return $order !== null && $this->hiddenNoticeLabelChecker->isHiddenForOrder($order);
    }

    protected function getOrder(): ?\Magento\Sales\Api\Data\OrderInterface
    {
        $orderId = (int) $this->getData('order_id');

        if (!$orderId) {
            return null;
        }

        try {
            return $this->orderRepository->get($orderId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            return null;
        }
    }
}
