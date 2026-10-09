<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Model\NoticeLabel;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class HiddenNoticeLabelCheckerTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker $hiddenNoticeLabelChecker;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->hiddenNoticeLabelChecker = $this->objectManager->get(\MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker::class);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, ['hide_notice_label' => 1], as: 'hidden_product')]
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'visible_product')]
    public function testQuoteHidesNoticeWhenAllProductsDo(): void
    {
        $fixtures = $this->objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $productRepository = $this->objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $quote = $this->objectManager->create(\Magento\Quote\Model\Quote::class);
        $quote->addProduct($productRepository->get($fixtures->get('hidden_product')->getSku()));

        $this->assertTrue($this->hiddenNoticeLabelChecker->isHiddenForQuote($quote));

        $quote->addProduct($productRepository->get($fixtures->get('visible_product')->getSku()));

        $this->assertFalse($this->hiddenNoticeLabelChecker->isHiddenForQuote($quote));
    }

    public function testOrderHidesNoticeWhenAllItemsDo(): void
    {
        $this->assertTrue($this->hiddenNoticeLabelChecker->isHiddenForOrder($this->createOrder([1, 1])));
        $this->assertFalse($this->hiddenNoticeLabelChecker->isHiddenForOrder($this->createOrder([1, 0])));
        $this->assertFalse($this->hiddenNoticeLabelChecker->isHiddenForOrder($this->createOrder([1, null])));
        $this->assertFalse($this->hiddenNoticeLabelChecker->isHiddenForOrder($this->createOrder([])));
    }

    protected function createOrder(array $hideNoticeLabelSnapshots): \Magento\Sales\Model\Order
    {
        $order = $this->objectManager->create(\Magento\Sales\Model\Order::class);

        foreach ($hideNoticeLabelSnapshots as $hideNoticeLabelSnapshot) {
            $orderItem = $this->objectManager->create(\Magento\Sales\Model\Order\Item::class);
            $buyRequest = $hideNoticeLabelSnapshot === null ? ['qty' => 1] : ['qty' => 1, 'hide_notice_label' => $hideNoticeLabelSnapshot];
            $orderItem->setProductOptions(['info_buyRequest' => $buyRequest]);
            $order->addItem($orderItem);
        }

        return $order;
    }
}
