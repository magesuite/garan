<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Model\Checkout\CustomerData\QuoteItemAdditionalDataProcessor;

class WarrantyLabelTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface&\PHPUnit\Framework\MockObject\MockObject $warrantyLabelResolver;

    protected \MageSuite\Garan\Model\WarrantyLabel\DataMapper&\PHPUnit\Framework\MockObject\MockObject $warrantyLabelDataMapper;

    protected \MageSuite\Garan\Helper\Configuration&\PHPUnit\Framework\MockObject\MockObject $configuration;

    protected \MageSuite\Garan\Model\Checkout\CustomerData\QuoteItemAdditionalDataProcessor\WarrantyLabel $processor;

    protected function setUp(): void
    {
        $this->warrantyLabelResolver = $this->createMock(\MageSuite\Garan\Api\WarrantyLabelResolverInterface::class);
        $this->warrantyLabelDataMapper = $this->createMock(\MageSuite\Garan\Model\WarrantyLabel\DataMapper::class);
        $this->configuration = $this->createMock(\MageSuite\Garan\Helper\Configuration::class);

        $this->processor = new \MageSuite\Garan\Model\Checkout\CustomerData\QuoteItemAdditionalDataProcessor\WarrantyLabel(
            $this->warrantyLabelResolver,
            $this->warrantyLabelDataMapper,
            $this->configuration
        );
    }

    public function testIsEnabledReflectsConfiguration(): void
    {
        $this->configuration->method('isEnabled')->willReturn(true);

        $this->assertTrue($this->processor->isEnabled());
    }

    public function testIsDisabledReflectsConfiguration(): void
    {
        $this->configuration->method('isEnabled')->willReturn(false);

        $this->assertFalse($this->processor->isEnabled());
    }

    public function testExecuteResolvesFromTheItemsProduct(): void
    {
        $product = $this->createMock(\Magento\Catalog\Model\Product::class);
        $item = $this->createMock(\Magento\Quote\Model\Quote\Item::class);
        $item->method('getProduct')->willReturn($product);

        $warrantyLabel = $this->createMock(\MageSuite\Garan\Api\Data\WarrantyLabelInterface::class);
        $this->warrantyLabelResolver->expects($this->once())->method('resolveForProduct')->with($product)->willReturn($warrantyLabel);
        $this->warrantyLabelDataMapper->method('toArray')->with($warrantyLabel)->willReturn(['code' => 'statutory_2y']);

        $result = $this->processor->execute($item, []);

        $this->assertSame(['warranty_label' => ['code' => 'statutory_2y']], $result);
    }

    public function testExecuteSetsWarrantyLabelToNullWhenNoneResolves(): void
    {
        $product = $this->createMock(\Magento\Catalog\Model\Product::class);
        $item = $this->createMock(\Magento\Quote\Model\Quote\Item::class);
        $item->method('getProduct')->willReturn($product);

        $this->warrantyLabelResolver->method('resolveForProduct')->willReturn(null);
        $this->warrantyLabelDataMapper->expects($this->never())->method('toArray');

        $result = $this->processor->execute($item, []);

        $this->assertSame(['warranty_label' => null], $result);
    }
}
