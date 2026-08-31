<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\ViewModel;

class WarrantyLabelTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface&\PHPUnit\Framework\MockObject\MockObject $warrantyLabelResolver;

    protected \MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot&\PHPUnit\Framework\MockObject\MockObject $orderItemSnapshot;

    protected \MageSuite\Garan\Helper\Configuration&\PHPUnit\Framework\MockObject\MockObject $configuration;

    protected \MageSuite\Garan\ViewModel\WarrantyLabel $viewModel;

    protected function setUp(): void
    {
        $this->warrantyLabelResolver = $this->createMock(\MageSuite\Garan\Api\WarrantyLabelResolverInterface::class);
        $this->orderItemSnapshot = $this->createMock(\MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot::class);
        $this->configuration = $this->createMock(\MageSuite\Garan\Helper\Configuration::class);

        $this->viewModel = new \MageSuite\Garan\ViewModel\WarrantyLabel(
            $this->warrantyLabelResolver,
            $this->orderItemSnapshot,
            $this->configuration,
            $this->createMock(\Magento\Framework\Registry::class)
        );
    }

    public function testGetWarrantyLabelForProductChecksEnablementInTheGivenStore(): void
    {
        $this->configuration->expects($this->once())->method('isEnabled')->with(7)->willReturn(false);
        $this->warrantyLabelResolver->expects($this->never())->method('resolve');

        $this->assertNull($this->viewModel->getWarrantyLabelForProduct(10, 7));
    }

    public function testGetWarrantyLabelForProductResolvesWhenEnabledInTheGivenStore(): void
    {
        $this->configuration->method('isEnabled')->with(7)->willReturn(true);

        $warrantyLabel = $this->createMock(\MageSuite\Garan\Api\Data\WarrantyLabelInterface::class);
        $this->warrantyLabelResolver->expects($this->once())->method('resolve')->with(10, 7)->willReturn($warrantyLabel);

        $this->assertSame($warrantyLabel, $this->viewModel->getWarrantyLabelForProduct(10, 7));
    }

    public function testGetWarrantyLabelForOrderItemUsesTheSnapshotWithoutResolvingLive(): void
    {
        $orderItem = $this->createOrderItemMock();
        $snapshot = $this->createMock(\MageSuite\Garan\Api\Data\WarrantyLabelInterface::class);

        $this->configuration->method('isEnabled')->with(7)->willReturn(true);
        $this->orderItemSnapshot->method('read')->with($orderItem)->willReturn($snapshot);
        $this->warrantyLabelResolver->expects($this->never())->method('resolve');

        $this->assertSame($snapshot, $this->viewModel->getWarrantyLabelForOrderItem($orderItem));
    }

    public function testGetWarrantyLabelForOrderItemFallsBackToLiveResolveWithoutASnapshot(): void
    {
        $orderItem = $this->createOrderItemMock();
        $warrantyLabel = $this->createMock(\MageSuite\Garan\Api\Data\WarrantyLabelInterface::class);

        $this->orderItemSnapshot->method('read')->with($orderItem)->willReturn(null);
        $this->configuration->method('isEnabled')->with(7)->willReturn(true);
        $this->warrantyLabelResolver->expects($this->once())->method('resolve')->with(10, 7)->willReturn($warrantyLabel);

        $this->assertSame($warrantyLabel, $this->viewModel->getWarrantyLabelForOrderItem($orderItem));
    }

    public function testGetWarrantyLabelForOrderItemHidesTheSnapshotWhenDisabledInTheOrderStore(): void
    {
        $orderItem = $this->createOrderItemMock();

        $this->configuration->expects($this->once())->method('isEnabled')->with(7)->willReturn(false);
        $this->orderItemSnapshot->expects($this->never())->method('read');
        $this->warrantyLabelResolver->expects($this->never())->method('resolve');

        $this->assertNull($this->viewModel->getWarrantyLabelForOrderItem($orderItem));
    }

    protected function createOrderItemMock(): \Magento\Sales\Model\Order\Item&\PHPUnit\Framework\MockObject\MockObject
    {
        $order = $this->createMock(\Magento\Sales\Model\Order::class);
        $order->method('getStoreId')->willReturn(7);

        $orderItem = $this->createMock(\Magento\Sales\Model\Order\Item::class);
        $orderItem->method('getProductId')->willReturn(10);
        $orderItem->method('getOrder')->willReturn($order);

        return $orderItem;
    }
}
