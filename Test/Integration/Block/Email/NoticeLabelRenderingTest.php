<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block\Email;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class NoticeLabelRenderingTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\View\LayoutInterface $layout = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->layout = $objectManager->get(\Magento\Framework\View\LayoutInterface::class);
    }

    protected function renderBlock(int $orderId): string
    {
        $block = $this->layout->createBlock(
            \MageSuite\Garan\Block\Email\NoticeLabel::class,
            'garan.email.notice-label.test.' . uniqid()
        );
        $block->setTemplate('MageSuite_Garan::email/notice-label.phtml');
        $block->setData('order_id', $orderId);
        $block->setData(
            'view_model',
            \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\NoticeLabel::class)
        );

        return $block->toHtml();
    }

    protected function placeOrder(): \Magento\Sales\Api\Data\OrderInterface
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $orderPlacementBuilder = $objectManager->get(\MageSuite\Garan\Test\Integration\OrderPlacementFixtureBuilder::class);

        return $orderPlacementBuilder->placeOrderAsGuest(
            'garan-legal-guarantee-notice-email-test@example.com',
            $product->getSku()
        );
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-legal-guarantee-notice-email-product'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config(
        'garan/notice_label/external_url',
        'https://europa.eu/youreurope/guarantees',
        'store',
        'default'
    )]
    public function testRendersNoticeWhenConfigured(): void
    {
        $order = $this->placeOrder();

        $html = $this->renderBlock((int) $order->getEntityId());

        $this->assertStringContainsString('cs-garan-notice-label', $html);
        $this->assertStringContainsString('>Your legal guarantee rights<', $html);
        $this->assertStringContainsString('garan/notice_label/notice.svg', $html);
        $this->assertStringContainsString('href="https://europa.eu/youreurope/guarantees"', $html);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-legal-guarantee-notice-email-disabled-product'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    public function testRendersNothingWhenDisabled(): void
    {
        $order = $this->placeOrder();

        $this->assertSame('', $this->renderBlock((int) $order->getEntityId()));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-legal-guarantee-notice-email-hidden-product', 'hide_notice_label' => 1],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    public function testHiddenWhenAllOrderedProductsHideIt(): void
    {
        $order = $this->placeOrder();

        $this->assertSame('', $this->renderBlock((int) $order->getEntityId()));
    }

    public function testRendersNothingWhenOrderIdMissing(): void
    {
        $this->assertSame('', $this->renderBlock(0));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-legal-guarantee-notice-email-surface-disabled-product'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_email', '0', 'store', 'default')]
    public function testHiddenWhenEmailSurfaceDisabled(): void
    {
        $order = $this->placeOrder();

        $this->assertSame('', $this->renderBlock((int) $order->getEntityId()));
    }
}
