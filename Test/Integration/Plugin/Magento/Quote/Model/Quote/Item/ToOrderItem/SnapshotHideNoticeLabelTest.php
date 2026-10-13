<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Plugin\Magento\Quote\Model\Quote\Item\ToOrderItem;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class SnapshotHideNoticeLabelTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \Magento\TestFramework\Fixture\DataFixtureStorage $fixtures;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->fixtures = $this->objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, ['hide_notice_label' => 1], as: 'product')]
    public function testFlagIsSavedWhenProductHidesNotice(): void
    {
        $buyRequest = $this->convertToOrderItem(['qty' => 1])->getProductOptionByCode('info_buyRequest');

        $this->assertSame(1, $buyRequest['hide_notice_label']);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testStaleReorderFlagIsDropped(): void
    {
        $buyRequest = $this->convertToOrderItem(['qty' => 1, 'hide_notice_label' => 1])->getProductOptionByCode('info_buyRequest');

        $this->assertArrayNotHasKey('hide_notice_label', $buyRequest);
        $this->assertEquals(1, $buyRequest['qty']);
    }

    protected function convertToOrderItem(array $buyRequest): \Magento\Sales\Model\Order\Item
    {
        $product = $this->objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class)
            ->get($this->fixtures->get('product')->getSku());
        $quote = $this->objectManager->create(\Magento\Quote\Model\Quote::class);
        $quoteItem = $quote->addProduct($product, new \Magento\Framework\DataObject($buyRequest));

        return $this->objectManager->get(\Magento\Quote\Model\Quote\Item\ToOrderItem::class)->convert($quoteItem);
    }
}
