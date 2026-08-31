<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Indexer;

class InvalidateProductLabelIndex
{
    public function __construct(
        protected \Magento\Framework\Indexer\IndexerRegistry $indexerRegistry
    ) {
    }

    /**
     * A rule or label type change can affect any product in the catalog - there is no cheap way
     * to know in advance which ones - so this invalidates the whole indexer rather than trying to
     * work out an affected product list. It deliberately does not reindex synchronously here: this
     * runs from the rule/label type model's own save_after event, i.e. still inside that model's
     * save transaction, and the full reindexer's table-swap does DDL (TRUNCATE/RENAME), which most
     * DB drivers refuse to run inside an open transaction. Same "Reindex required" until the next
     * scheduled run or a manual reindex as every other indexer on this project.
     */
    public function execute(): void
    {
        $this->indexerRegistry->get(\MageSuite\Garan\Model\Indexer\ProductLabel::INDEXER_ID)->invalidate();
    }
}
