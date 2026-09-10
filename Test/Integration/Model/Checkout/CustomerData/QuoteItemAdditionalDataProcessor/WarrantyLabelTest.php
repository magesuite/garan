<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Model\Checkout\CustomerData\QuoteItemAdditionalDataProcessor;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class WarrantyLabelTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Checkout\CustomerData\ItemPoolInterface $itemPool = null;

    protected ?\Magento\Quote\Api\CartManagementInterface $cartManagement = null;

    protected ?\Magento\Quote\Api\CartRepositoryInterface $cartRepository = null;

    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository = null;

    protected ?\MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository = null;

    protected ?\MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory = null;

    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->itemPool = $objectManager->get(\Magento\Checkout\CustomerData\ItemPoolInterface::class);
        $this->cartManagement = $objectManager->get(\Magento\Quote\Api\CartManagementInterface::class);
        $this->cartRepository = $objectManager->get(\Magento\Quote\Api\CartRepositoryInterface::class);
        $this->productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $this->labelTypeRepository = $objectManager->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $this->labelTypeFactory = $objectManager->get(\MageSuite\Garan\Model\LabelTypeFactory::class);
        $this->fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('quote_additional_data/general/is_enabled', '1')]
    public function testMinicartItemDataGetsWarrantyLabelPopulated(): void
    {
        $product = $this->fixtures->get('product');

        $labelType = $this->labelTypeFactory->create();
        $labelType->setCode('garan_minicart_item_test');
        $labelType->setCategory(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY);
        $labelType->setDurationMonths(24);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setTitle('Minicart Item Warranty Label');
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);
        $labelType = $this->labelTypeRepository->save($labelType);

        $product = $this->productRepository->get($product->getSku());
        $product->setData(\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelAttribute::ATTRIBUTE_CODE, $labelType->getId());
        $this->productRepository->save($product);

        $cartId = $this->cartManagement->createEmptyCart();
        $quote = $this->cartRepository->get($cartId);
        $quote->addProduct($this->productRepository->get($product->getSku()), 1);
        $this->cartRepository->save($quote);

        $quote = $this->cartRepository->get($cartId);
        $quoteItem = $quote->getAllVisibleItems()[0];

        $itemData = $this->itemPool->getItemData($quoteItem);

        $this->assertArrayHasKey('warranty_label', $itemData);
        $this->assertSame('garan_minicart_item_test', $itemData['warranty_label']['code']);
        $this->assertSame('Minicart Item Warranty Label', $itemData['warranty_label']['title']);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('quote_additional_data/general/is_enabled', '1')]
    public function testMinicartItemDataSetsWarrantyLabelToNullWhenProductHasNone(): void
    {
        $product = $this->fixtures->get('product');

        $cartId = $this->cartManagement->createEmptyCart();
        $quote = $this->cartRepository->get($cartId);
        $quote->addProduct($this->productRepository->get($product->getSku()), 1);
        $this->cartRepository->save($quote);

        $quote = $this->cartRepository->get($cartId);
        $quoteItem = $quote->getAllVisibleItems()[0];

        $itemData = $this->itemPool->getItemData($quoteItem);

        $this->assertArrayHasKey('warranty_label', $itemData);
        $this->assertNull($itemData['warranty_label']);
    }
}
