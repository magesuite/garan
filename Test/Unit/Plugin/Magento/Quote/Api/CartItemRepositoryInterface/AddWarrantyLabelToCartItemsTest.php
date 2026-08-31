<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Plugin\Magento\Quote\Api\CartItemRepositoryInterface;

class AddWarrantyLabelToCartItemsTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface&\PHPUnit\Framework\MockObject\MockObject $warrantyLabelResolver;

    protected \MageSuite\Garan\Helper\Configuration&\PHPUnit\Framework\MockObject\MockObject $configuration;

    protected \MageSuite\Garan\Plugin\Magento\Quote\Api\CartItemRepositoryInterface\AddWarrantyLabelToCartItems $plugin;

    protected function setUp(): void
    {
        $this->warrantyLabelResolver = $this->createMock(\MageSuite\Garan\Api\WarrantyLabelResolverInterface::class);
        $this->configuration = $this->createMock(\MageSuite\Garan\Helper\Configuration::class);

        $this->plugin = new \MageSuite\Garan\Plugin\Magento\Quote\Api\CartItemRepositoryInterface\AddWarrantyLabelToCartItems(
            $this->warrantyLabelResolver,
            $this->createMock(\Magento\Quote\Api\Data\CartItemExtensionFactory::class),
            $this->configuration
        );
    }

    public function testResolvesFromTheAlreadyLoadedProductInsteadOfReloadingItByProductId(): void
    {
        $this->configuration->method('isEnabled')->willReturn(true);

        $product = $this->createMock(\Magento\Catalog\Model\Product::class);

        $item = $this->createMock(\Magento\Quote\Model\Quote\Item::class);
        $item->method('getProduct')->willReturn($product);

        $this->warrantyLabelResolver->expects($this->once())->method('resolveForProduct')->with($product);
        $this->warrantyLabelResolver->expects($this->never())->method('resolve');

        $this->plugin->afterGetList($this->createMock(\Magento\Quote\Api\CartItemRepositoryInterface::class), [$item]);
    }

    public function testSkipsResolutionEntirelyWhenDisabled(): void
    {
        $this->configuration->method('isEnabled')->willReturn(false);

        $item = $this->createMock(\Magento\Quote\Model\Quote\Item::class);

        $this->warrantyLabelResolver->expects($this->never())->method('resolveForProduct');
        $this->warrantyLabelResolver->expects($this->never())->method('resolve');

        $this->plugin->afterGetList($this->createMock(\Magento\Quote\Api\CartItemRepositoryInterface::class), [$item]);
    }
}
