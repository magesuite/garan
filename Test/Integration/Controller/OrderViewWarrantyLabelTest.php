<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Controller;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class OrderViewWarrantyLabelTest extends \Magento\TestFramework\TestCase\AbstractController
{
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Customer\Test\Fixture\Customer::class, as: 'customer')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-order-view-product', 'name' => 'Garan Order View Product'],
        as: 'product'
    )]
    public function testOrderViewShowsWarrantyLabelInTheItemsGrid(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();

        $customer = $fixtures->get('customer');
        $product = $fixtures->get('product');

        $labelTypeFactory = $objectManager->get(\MageSuite\Garan\Model\LabelTypeFactory::class);
        $labelTypeRepository = $objectManager->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);

        $labelType = $labelTypeFactory->create();
        $labelType->setCode('garan_order_view_test');
        $labelType->setCategory(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY);
        $labelType->setDurationMonths(24);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setTitle('Order View Warranty Label');
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);
        $labelType = $labelTypeRepository->save($labelType);

        $product = $productRepository->get($product->getSku());
        $product->setData(\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelAttribute::ATTRIBUTE_CODE, $labelType->getId());
        $productRepository->save($product);

        $orderFixture = $objectManager->create(\Magento\Sales\Test\Fixture\PlaceOrderWithCustomerOrGuest::class);
        $order = $orderFixture->apply([
            'customer_id' => (int)$customer->getId(),
            'customer_is_guest' => false,
            'customer_email' => $customer->getEmail(),
            'items' => [
                ['sku' => $product->getSku(), 'qty' => 1, 'price' => 20.00, 'base_price' => 20.00],
            ],
        ]);

        $customerSession = $objectManager->get(\Magento\Customer\Model\Session::class);
        $customerSession->loginById((int)$customer->getId());

        $this->dispatch('sales/order/view/order_id/' . $order->getEntityId());

        $body = (string) $this->getResponse()->getBody();

        $this->assertStringContainsString('garan-warranty-label', $body);
        $this->assertStringContainsString('Order View Warranty Label', $body);
    }
}
