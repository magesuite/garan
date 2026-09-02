<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Indexer;

class ReindexProductLabelRow
{
    public function __construct(
        protected \Magento\Framework\Indexer\IndexerRegistry $indexerRegistry
    ) {
    }

    public function execute(int $productId): void
    {
        $indexer = $this->indexerRegistry->get(\MageSuite\Garan\Model\Indexer\ProductLabel::INDEXER_ID);

        if ($indexer->isScheduled()) {
            return;
        }

        $indexer->reindexRow($productId);
    }
}
