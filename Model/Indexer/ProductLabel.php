<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Indexer;

class ProductLabel implements
    \Magento\Framework\Indexer\ActionInterface,
    \Magento\Framework\Mview\ActionInterface
{
    public const INDEXER_ID = 'garan_product_label';

    public function __construct(
        protected \MageSuite\Garan\Model\Indexer\ProductLabel\Action\Full $fullAction,
        protected \MageSuite\Garan\Model\Indexer\ProductLabel\Action\Rows $rowsAction,
        protected \Magento\Framework\Indexer\CacheContext $cacheContext
    ) {
    }

    public function execute($ids): void //phpcs:ignore
    {
        $ids = array_unique(array_map('intval', (array)$ids));

        if (empty($ids)) {
            return;
        }

        $this->rowsAction->execute($ids);
        $this->cacheContext->registerEntities(\Magento\Catalog\Model\Product::CACHE_TAG, $ids);
    }

    public function executeFull(): void
    {
        $affectedIds = $this->fullAction->execute();

        if (!empty($affectedIds)) {
            $this->cacheContext->registerEntities(\Magento\Catalog\Model\Product::CACHE_TAG, $affectedIds);
        }

        $this->cacheContext->registerTags([\Magento\Catalog\Model\Product::CACHE_TAG]);
    }

    public function executeList(array $ids): void
    {
        $this->execute($ids);
    }

    public function executeRow($id): void //phpcs:ignore
    {
        $this->execute([$id]);
    }
}
