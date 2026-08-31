<?php

declare(strict_types=1);

namespace MageSuite\Garan\Observer;

class InvalidateProductLabelIndex implements \Magento\Framework\Event\ObserverInterface
{
    public function __construct(
        protected \MageSuite\Garan\Model\Indexer\InvalidateProductLabelIndex $invalidateProductLabelIndex
    ) {
    }

    public function execute(\Magento\Framework\Event\Observer $observer): void
    {
        $this->invalidateProductLabelIndex->execute();
    }
}
