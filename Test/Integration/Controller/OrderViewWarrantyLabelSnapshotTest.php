<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Controller;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class OrderViewWarrantyLabelSnapshotTest extends \Magento\TestFramework\TestCase\AbstractController
{
    protected ?\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder $fixtureBuilder = null;

    protected ?\MageSuite\Garan\Test\Integration\OrderPlacementFixtureBuilder $orderPlacementBuilder = null;

    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository = null;

    protected function setUp(): void
    {
        parent::setUp();

        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->fixtureBuilder = $objectManager->get(\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder::class);
        $this->orderPlacementBuilder = $objectManager->get(\MageSuite\Garan\Test\Integration\OrderPlacementFixtureBuilder::class);
        $this->productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
    }

    protected function tearDown(): void
    {
        $this->fixtureBuilder->rollback();

        parent::tearDown();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Customer\Test\Fixture\Customer::class, as: 'customer')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-order-view-snapshot-product', 'name' => 'Garan Order View Snapshot Product'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testOrderPlacedThroughCheckoutKeepsShowingTheLabelAsItWasAtPurchaseTime(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();

        $customer = $fixtures->get('customer');
        $product = $fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_order_view_snapshot_test', 'Title At Purchase Time');
        $labelTypeId = (int)$labelType->getId();

        $this->fixtureBuilder->assignLabelToProduct($this->productRepository->get($product->getSku()), $labelType);

        $order = $this->orderPlacementBuilder->placeOrderForCustomer((int)$customer->getId(), $product->getSku());
        $orderItem = current($order->getAllItems());

        $this->assertNotFalse($orderItem, 'Order was placed without an item.');
        $this->assertNotEmpty(
            $orderItem->getData(\MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot::DATA_KEY),
            'The warranty label snapshot was not captured at checkout.'
        );

        $this->changeLabelTitleAfterPurchase($labelTypeId, 'Title Changed After Purchase');
        $this->forgetMemoizedResolverInstances($objectManager);

        $warrantyLabel = $objectManager->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class)
            ->getWarrantyLabelForOrderItem($orderItem);

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('Title At Purchase Time', $warrantyLabel->getTitle());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Customer\Test\Fixture\Customer::class, as: 'customer')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-order-view-snapshot-override-product', 'name' => 'Garan Order View Snapshot Override Product'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testOrderPlacedThroughCheckoutCapturesProductLevelOverridesInSnapshot(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();

        $customer = $fixtures->get('customer');
        $product = $fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_order_view_snapshot_override_test', 'Label Without Override');
        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $product = $this->productRepository->get($product->getSku());
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelTitleOverrideAttribute::TITLE_OVERRIDE_ATTRIBUTE_CODE,
            'Overridden Title At Purchase Time'
        );
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::DURATION_YEARS_OVERRIDE_ATTRIBUTE_CODE,
            9
        );
        $this->productRepository->save($product);

        $order = $this->orderPlacementBuilder->placeOrderForCustomer((int)$customer->getId(), $product->getSku());
        $orderItem = current($order->getAllItems());

        $this->assertNotFalse($orderItem, 'Order was placed without an item.');

        $snapshot = $objectManager->get(\MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot::class)->read($orderItem);

        $this->assertNotNull($snapshot, 'The warranty label snapshot was not captured at checkout.');
        $this->assertSame('Overridden Title At Purchase Time', $snapshot->getTitle());
        $this->assertSame(9, $snapshot->getDurationYears());
    }

    protected function changeLabelTitleAfterPurchase(int $labelTypeId, string $newTitle): void
    {
        $labelTypeRepository = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);

        $labelType = $labelTypeRepository->getById($labelTypeId);
        $labelType->setStoreContent([
            ['store_id' => \Magento\Store\Model\Store::DEFAULT_STORE_ID, 'title' => $newTitle, 'url' => null],
        ]);
        $labelTypeRepository->save($labelType);
    }

    protected function forgetMemoizedResolverInstances(\Magento\TestFramework\ObjectManager $objectManager): void
    {
        $objectManager->removeSharedInstance(\MageSuite\Garan\Api\WarrantyLabelResolverInterface::class);
        $objectManager->removeSharedInstance(\MageSuite\Garan\Model\WarrantyLabelResolver::class);
        $objectManager->removeSharedInstance(\MageSuite\Garan\ViewModel\WarrantyLabel::class);
    }
}
