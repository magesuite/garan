<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Indexer;

class InvalidateProductLabelIndex
{
    public function __construct(
        protected \Magento\Framework\Indexer\IndexerRegistry $indexerRegistry,
        protected \Magento\Framework\App\ResourceConnection $resourceConnection
    ) {
    }

    public function execute(): void
    {
        $indexer = $this->indexerRegistry->get(\MageSuite\Garan\Model\Indexer\ProductLabel::INDEXER_ID);

        if ($indexer->isScheduled() || $this->isInsideTransaction()) {
            $indexer->invalidate();

            return;
        }

        $indexer->reindexAll();
    }

    protected function isInsideTransaction(): bool
    {
        return $this->resourceConnection->getConnection()->getTransactionLevel() > 0;
    }
}
