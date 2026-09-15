<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block\Email;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class LegalGuaranteeNoticeRenderingTest extends \PHPUnit\Framework\TestCase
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
            \MageSuite\Garan\Block\Email\LegalGuaranteeNotice::class,
            'garan.email.legal-guarantee-notice.test.' . uniqid()
        );
        $block->setTemplate('MageSuite_Garan::email/legal-guarantee-notice.phtml');
        $block->setData('order_id', $orderId);
        $block->setData(
            'view_model',
            \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\LegalGuaranteeNotice::class)
        );

        return $block->toHtml();
    }

    protected function placeOrder(): \Magento\Sales\Api\Data\OrderInterface
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $orderFixture = $objectManager->create(\Magento\Sales\Test\Fixture\PlaceOrderWithCustomerOrGuest::class);

        return $orderFixture->apply([
            'customer_is_guest' => true,
            'customer_email' => 'garan-legal-guarantee-notice-email-test@example.com',
            'items' => [
                ['sku' => $product->getSku(), 'qty' => 1, 'price' => 20.00, 'base_price' => 20.00],
            ],
        ]);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-legal-guarantee-notice-email-product'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/image', 'notice.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config(
        'garan/legal_guarantee_notice/external_url',
        'https://europa.eu/youreurope/guarantees',
        'store',
        'default'
    )]
    public function testRendersNoticeWhenEnabledAndImageConfigured(): void
    {
        $order = $this->placeOrder();

        $html = $this->renderBlock((int) $order->getEntityId());

        $this->assertStringContainsString('garan-legal-guarantee-notice', $html);
        $this->assertStringContainsString('>Your legal guarantee rights<', $html);
        $this->assertStringContainsString('garan/legal_guarantee_notice/notice.svg', $html);
        $this->assertStringContainsString('href="https://europa.eu/youreurope/guarantees"', $html);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-legal-guarantee-notice-email-disabled-product'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/image', 'notice.svg', 'store', 'default')]
    public function testRendersNothingWhenDisabled(): void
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
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/image', 'notice.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/show_in_email', '0', 'store', 'default')]
    public function testRendersNothingWhenEmailSurfaceDisabled(): void
    {
        $order = $this->placeOrder();

        $this->assertSame('', $this->renderBlock((int) $order->getEntityId()));
    }
}
