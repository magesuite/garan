<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Plugin\Magento\Quote\Model\Quote\Item\ToOrderItem;

class SnapshotWarrantyLabelTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface&\PHPUnit\Framework\MockObject\MockObject $warrantyLabelResolver;

    protected \MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot&\PHPUnit\Framework\MockObject\MockObject $orderItemSnapshot;

    protected \MageSuite\Garan\Helper\Configuration&\PHPUnit\Framework\MockObject\MockObject $configuration;

    protected \MageSuite\Garan\Plugin\Magento\Quote\Model\Quote\Item\ToOrderItem\SnapshotWarrantyLabel $plugin;

    protected function setUp(): void
    {
        $this->warrantyLabelResolver = $this->createMock(\MageSuite\Garan\Api\WarrantyLabelResolverInterface::class);
        $this->orderItemSnapshot = $this->createMock(\MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot::class);
        $this->configuration = $this->createMock(\MageSuite\Garan\Helper\Configuration::class);

        $this->plugin = new \MageSuite\Garan\Plugin\Magento\Quote\Model\Quote\Item\ToOrderItem\SnapshotWarrantyLabel(
            $this->warrantyLabelResolver,
            $this->orderItemSnapshot,
            $this->configuration
        );
    }

    public function testStoresTheSnapshotOnTheResultWhenALabelResolves(): void
    {
        $warrantyLabel = $this->createMock(\MageSuite\Garan\Api\Data\WarrantyLabelInterface::class);
        $product = $this->createMock(\Magento\Catalog\Api\Data\ProductInterface::class);

        $this->configuration->method('isEnabled')->with(7)->willReturn(true);
        $this->warrantyLabelResolver->expects($this->once())->method('resolveForProduct')->with($product, 7)->willReturn($warrantyLabel);
        $this->warrantyLabelResolver->expects($this->never())->method('resolve');
        $this->orderItemSnapshot->method('build')->with($warrantyLabel)->willReturn('{"code":"statutory_2y"}');

        $result = $this->createMock(\Magento\Sales\Model\Order\Item::class);
        $result->expects($this->once())->method('setData')
            ->with(\MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot::DATA_KEY, '{"code":"statutory_2y"}');

        $this->plugin->afterConvert(
            $this->createMock(\Magento\Quote\Model\Quote\Item\ToOrderItem::class),
            $result,
            $this->createQuoteItemMock($product, 7)
        );
    }

    public function testDoesNothingWhenDisabledInTheQuoteStore(): void
    {
        $this->configuration->method('isEnabled')->with(7)->willReturn(false);
        $this->warrantyLabelResolver->expects($this->never())->method('resolveForProduct');
        $this->warrantyLabelResolver->expects($this->never())->method('resolve');

        $result = $this->createMock(\Magento\Sales\Model\Order\Item::class);
        $result->expects($this->never())->method('setData');

        $this->plugin->afterConvert(
            $this->createMock(\Magento\Quote\Model\Quote\Item\ToOrderItem::class),
            $result,
            $this->createQuoteItemMock($this->createMock(\Magento\Catalog\Api\Data\ProductInterface::class), 7)
        );
    }

    public function testDoesNothingWhenNoLabelResolves(): void
    {
        $product = $this->createMock(\Magento\Catalog\Api\Data\ProductInterface::class);

        $this->configuration->method('isEnabled')->with(7)->willReturn(true);
        $this->warrantyLabelResolver->method('resolveForProduct')->with($product, 7)->willReturn(null);

        $result = $this->createMock(\Magento\Sales\Model\Order\Item::class);
        $result->expects($this->never())->method('setData');

        $this->plugin->afterConvert(
            $this->createMock(\Magento\Quote\Model\Quote\Item\ToOrderItem::class),
            $result,
            $this->createQuoteItemMock($product, 7)
        );
    }

    protected function createQuoteItemMock(
        \Magento\Catalog\Api\Data\ProductInterface $product,
        int $storeId
    ): \Magento\Quote\Model\Quote\Item\AbstractItem&\PHPUnit\Framework\MockObject\MockObject {
        $quote = $this->createMock(\Magento\Quote\Model\Quote::class);
        $quote->method('getStoreId')->willReturn($storeId);

        $item = $this->createMock(\Magento\Quote\Model\Quote\Item\AbstractItem::class);
        $item->method('getProduct')->willReturn($product);
        $item->method('getQuote')->willReturn($quote);

        return $item;
    }
}
