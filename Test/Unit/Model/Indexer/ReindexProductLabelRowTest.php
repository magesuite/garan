<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Model\Indexer;

class ReindexProductLabelRowTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Framework\Indexer\IndexerInterface&\PHPUnit\Framework\MockObject\MockObject $indexer;

    protected \MageSuite\Garan\Model\Indexer\ReindexProductLabelRow $reindexProductLabelRow;

    protected function setUp(): void
    {
        $this->indexer = $this->createMock(\Magento\Framework\Indexer\IndexerInterface::class);

        $indexerRegistry = $this->createMock(\Magento\Framework\Indexer\IndexerRegistry::class);
        $indexerRegistry->method('get')
            ->with(\MageSuite\Garan\Model\Indexer\ProductLabel::INDEXER_ID)
            ->willReturn($this->indexer);

        $this->reindexProductLabelRow = new \MageSuite\Garan\Model\Indexer\ReindexProductLabelRow($indexerRegistry);
    }

    public function testReindexesTheRowImmediatelyWhenIndexerIsNotScheduled(): void
    {
        $this->indexer->method('isScheduled')->willReturn(false);

        $this->indexer->expects($this->once())->method('reindexRow')->with(10);

        $this->reindexProductLabelRow->execute(10);
    }

    public function testDoesNothingWhenIndexerIsScheduled(): void
    {
        $this->indexer->method('isScheduled')->willReturn(true);

        $this->indexer->expects($this->never())->method('reindexRow');

        $this->reindexProductLabelRow->execute(10);
    }
}
