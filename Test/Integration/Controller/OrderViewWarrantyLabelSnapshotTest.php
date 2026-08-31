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
    public function testOrderPlacedThroughCheckoutKeepsShowingTheLabelAsItWasAtPurchaseTime(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();

        $customer = $fixtures->get('customer');
        $product = $fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_order_view_snapshot_test', 'Title At Purchase Time');
        $labelTypeId = (int)$labelType->getId();

        $this->assignLabelToProduct($product->getSku(), $labelTypeId);

        $order = $this->orderPlacementBuilder->placeOrderForCustomer((int)$customer->getId(), $product->getSku());
        $orderItem = current($order->getAllItems());

        $this->assertNotFalse($orderItem, 'Order was placed without an item.');
        $this->assertNotEmpty(
            $orderItem->getData(\MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot::DATA_KEY),
            'The warranty label snapshot was not captured at checkout.'
        );

        $this->changeLabelTitleAfterPurchase($labelTypeId, 'Title Changed After Purchase');
        $this->forgetMemoizedResolverInstances($objectManager);

        $objectManager->get(\Magento\Customer\Model\Session::class)->loginById((int)$customer->getId());
        $this->dispatch('sales/order/view/order_id/' . $order->getEntityId());

        $body = (string)$this->getResponse()->getBody();

        $this->assertStringContainsString('Title At Purchase Time', $body);
        $this->assertStringNotContainsString('Title Changed After Purchase', $body);
    }

    protected function assignLabelToProduct(string $sku, int $labelTypeId): void
    {
        $product = $this->productRepository->get($sku);
        $product->setData(\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelAttribute::ATTRIBUTE_CODE, $labelTypeId);
        $this->productRepository->save($product);
    }

    /**
     * store_content has to be resubmitted in full, exactly like the admin form's Save controller does,
     * since a plain setTitle() alone doesn't touch the per-store rows _afterSave() actually persists from.
     */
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

    /**
     * WarrantyLabelResolver memoizes per product/store within one PHP process - a real shopper's later
     * visit to the order-view page is a separate request with none of that in-memory state, so drop the
     * shared instances to keep this test honest about what a fresh request would see.
     */
    protected function forgetMemoizedResolverInstances(\Magento\TestFramework\ObjectManager $objectManager): void
    {
        $objectManager->removeSharedInstance(\MageSuite\Garan\Api\WarrantyLabelResolverInterface::class);
        $objectManager->removeSharedInstance(\MageSuite\Garan\Model\WarrantyLabelResolver::class);
        $objectManager->removeSharedInstance(\MageSuite\Garan\ViewModel\WarrantyLabel::class);
    }
}
