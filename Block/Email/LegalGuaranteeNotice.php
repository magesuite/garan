<?php

declare(strict_types=1);

namespace MageSuite\Garan\Block\Email;

class LegalGuaranteeNotice extends \Magento\Framework\View\Element\Template
{
    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        protected \Magento\Sales\Api\OrderRepositoryInterface $orderRepository,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getOrderStoreId(): ?int
    {
        $orderId = (int) $this->getData('order_id');

        if (!$orderId) {
            return null;
        }

        return (int) $this->orderRepository->get($orderId)->getStoreId();
    }
}
