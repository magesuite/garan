<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Controller;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class ProductViewNoticeLabelTest extends \Magento\TestFramework\TestCase\AbstractController
{
    protected ?\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder $fixtureBuilder = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtureBuilder = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->get(\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder::class);
    }

    protected function tearDown(): void
    {
        $this->fixtureBuilder->rollback();

        parent::tearDown();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/image', 'notice.png', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/show_in_description', '1', 'store', 'default')]
    public function testProductViewPageShowsNoticeLabelInDetailsGroup(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $this->dispatch('catalog/product/view/id/' . $product->getId());

        $body = (string) $this->getResponse()->getBody();

        $this->assertStringContainsString('garan-notice-label__image', $body);
        $this->assertStringContainsString('garan/legal_guarantee_notice/notice.png', $body);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/image', 'notice.png', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/show_in_description', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testProductViewPageShowsBothBuyboxLabelAndNoticeSectionTogether(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);

        $labelType = $this->fixtureBuilder->createLabelType('garan_combined_label_type', 'Combined Label Category');

        $product = $productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $this->dispatch('catalog/product/view/id/' . $product->getId());

        $body = (string) $this->getResponse()->getBody();

        $this->assertStringContainsString('garan-warranty-label', $body);
        $this->assertStringContainsString('Combined Label Category', $body);
        $this->assertStringContainsString('garan-notice-label__image', $body);
        $this->assertStringContainsString('garan/legal_guarantee_notice/notice.png', $body);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/show_in_buybox', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/buybox_link_text', 'Your Warranty Rights', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testProductViewPageRendersLegalGuaranteeNoticeBuyboxRightAfterWarrantyLabel(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);

        $labelType = $this->fixtureBuilder->createLabelType('garan_buybox_order_test', 'Buybox Order Test Label');

        $product = $productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $this->dispatch('catalog/product/view/id/' . $product->getId());

        $body = (string) $this->getResponse()->getBody();

        $warrantyLabelPosition = strpos($body, 'class="garan-warranty-label"');
        $buyboxNoticePosition = strpos($body, 'class="garan-warranty-label garan-legal-guarantee-notice-buybox"');

        $this->assertNotFalse($warrantyLabelPosition, 'Warranty label block was not rendered.');
        $this->assertNotFalse($buyboxNoticePosition, 'Legal guarantee notice buybox block was not rendered.');
        $this->assertLessThan(
            $buyboxNoticePosition,
            $warrantyLabelPosition,
            'Legal guarantee notice buybox must render immediately after the warranty label, not before it.'
        );
    }
}
