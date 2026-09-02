<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Indexer;

class InvalidateProductLabelIndex
{
    public function __construct(
        protected \Magento\Framework\Indexer\IndexerRegistry $indexerRegistry
    ) {
    }

    public function execute(): void
    {
        $this->indexerRegistry->get(\MageSuite\Garan\Model\Indexer\ProductLabel::INDEXER_ID)->invalidate();
    }
}
