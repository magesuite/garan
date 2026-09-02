<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Model\Indexer;

class InvalidateProductLabelIndexTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Framework\Indexer\IndexerInterface&\PHPUnit\Framework\MockObject\MockObject $indexer;

    protected \Magento\Framework\DB\Adapter\AdapterInterface&\PHPUnit\Framework\MockObject\MockObject $connection;

    protected \MageSuite\Garan\Model\Indexer\InvalidateProductLabelIndex $invalidateProductLabelIndex;

    protected function setUp(): void
    {
        $this->indexer = $this->createMock(\Magento\Framework\Indexer\IndexerInterface::class);

        $indexerRegistry = $this->createMock(\Magento\Framework\Indexer\IndexerRegistry::class);
        $indexerRegistry->method('get')
            ->with(\MageSuite\Garan\Model\Indexer\ProductLabel::INDEXER_ID)
            ->willReturn($this->indexer);

        $this->connection = $this->createMock(\Magento\Framework\DB\Adapter\AdapterInterface::class);

        $resourceConnection = $this->createMock(\Magento\Framework\App\ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($this->connection);

        $this->invalidateProductLabelIndex = new \MageSuite\Garan\Model\Indexer\InvalidateProductLabelIndex(
            $indexerRegistry,
            $resourceConnection
        );
    }

    public function testReindexesImmediatelyWhenIndexerIsNotScheduledAndNoTransactionIsOpen(): void
    {
        $this->indexer->method('isScheduled')->willReturn(false);
        $this->connection->method('getTransactionLevel')->willReturn(0);

        $this->indexer->expects($this->once())->method('reindexAll');
        $this->indexer->expects($this->never())->method('invalidate');

        $this->invalidateProductLabelIndex->execute();
    }

    public function testOnlyInvalidatesWhenIndexerIsScheduled(): void
    {
        $this->indexer->method('isScheduled')->willReturn(true);

        $this->indexer->expects($this->once())->method('invalidate');
        $this->indexer->expects($this->never())->method('reindexAll');

        $this->invalidateProductLabelIndex->execute();
    }

    public function testFallsBackToInvalidatingWhenNotScheduledButATransactionIsAlreadyOpen(): void
    {
        $this->indexer->method('isScheduled')->willReturn(false);
        $this->connection->method('getTransactionLevel')->willReturn(1);

        $this->indexer->expects($this->once())->method('invalidate');
        $this->indexer->expects($this->never())->method('reindexAll');

        $this->invalidateProductLabelIndex->execute();
    }
}
