<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Plugin\Magento\Quote\Api\CartItemRepositoryInterface;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class AddWarrantyLabelToCartItemsTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Quote\Api\CartItemRepositoryInterface $cartItemRepository = null;

    protected ?\Magento\Quote\Api\CartManagementInterface $cartManagement = null;

    protected ?\Magento\Quote\Api\CartRepositoryInterface $cartRepository = null;

    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository = null;

    protected ?\MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository = null;

    protected ?\MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory = null;

    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->cartItemRepository = $objectManager->get(\Magento\Quote\Api\CartItemRepositoryInterface::class);
        $this->cartManagement = $objectManager->get(\Magento\Quote\Api\CartManagementInterface::class);
        $this->cartRepository = $objectManager->get(\Magento\Quote\Api\CartRepositoryInterface::class);
        $this->productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $this->labelTypeRepository = $objectManager->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $this->labelTypeFactory = $objectManager->get(\MageSuite\Garan\Model\LabelTypeFactory::class);
        $this->fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testCartItemGetsWarrantyLabelExtensionAttributePopulated(): void
    {
        $product = $this->fixtures->get('product');

        $labelType = $this->labelTypeFactory->create();
        $labelType->setCode('garan_cart_item_test');
        $labelType->setCategory(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY);
        $labelType->setDurationMonths(24);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setTitle('Cart Item Warranty Label');
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);
        $labelType = $this->labelTypeRepository->save($labelType);

        $product = $this->productRepository->get($product->getSku());
        $product->setData(\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelAttribute::ATTRIBUTE_CODE, $labelType->getId());
        $this->productRepository->save($product);

        $cartId = $this->cartManagement->createEmptyCart();
        $quote = $this->cartRepository->get($cartId);
        $quote->addProduct($this->productRepository->get($product->getSku()), 1);
        $this->cartRepository->save($quote);

        $items = $this->cartItemRepository->getList($cartId);
        $this->assertNotEmpty($items);

        $item = reset($items);
        $extensionAttributes = $item->getExtensionAttributes();

        $this->assertNotNull($extensionAttributes);
        $warrantyLabel = $extensionAttributes->getWarrantyLabel();

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('garan_cart_item_test', $warrantyLabel->getCode());
        $this->assertSame('Cart Item Warranty Label', $warrantyLabel->getTitle());
    }
}
