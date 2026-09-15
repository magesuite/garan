<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block;

#[\Magento\TestFramework\Fixture\AppArea('frontend')]
#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class LegalGuaranteeNoticeBuyboxRenderingTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\View\LayoutInterface $layout = null;

    protected ?\Magento\Framework\Registry $registry = null;

    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures = null;

    protected ?\Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory = null;

    protected array $fixtureIconFileNames = [];

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->layout = $objectManager->get(\Magento\Framework\View\LayoutInterface::class);
        $this->registry = $objectManager->get(\Magento\Framework\Registry::class);
        $this->fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $this->mediaDirectory = $objectManager->get(\Magento\Framework\Filesystem::class)
            ->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
    }

    protected function tearDown(): void
    {
        foreach ($this->fixtureIconFileNames as $fileName) {
            $this->mediaDirectory->delete(\MageSuite\Garan\ViewModel\WarrantyLabel::PDP_ICON_MEDIA_PATH . $fileName);
        }

        $this->fixtureIconFileNames = [];
    }

    protected function createFixtureIcon(string $fileName): void
    {
        $this->mediaDirectory->writeFile(
            \MageSuite\Garan\ViewModel\WarrantyLabel::PDP_ICON_MEDIA_PATH . $fileName,
            'fixture-icon-bytes'
        );
        $this->fixtureIconFileNames[] = $fileName;
    }

    protected function renderBlock(\Magento\Catalog\Api\Data\ProductInterface $product): string
    {
        $this->registry->unregister('product');
        $this->registry->register('product', $product);

        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.legal-guarantee-notice-buybox.test.' . uniqid()
        );
        $block->setTemplate('MageSuite_Garan::product/legal-guarantee-notice-buybox.phtml');
        $block->setData(
            'view_model',
            \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class)
        );

        return $block->toHtml();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/show_in_buybox', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/buybox_link_text', 'Your Warranty Rights', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/pdp_design/icon', 'garan-notice-buybox-icon-test.png', 'store', 'default')]
    public function testShowsNoticeTriggerInBuyboxWithSameIconAsWarrantyLabel(): void
    {
        $this->createFixtureIcon('garan-notice-buybox-icon-test.png');

        $product = $this->fixtures->get('product');

        $html = $this->renderBlock($product);

        $this->assertStringContainsString('garan-warranty-label', $html);
        $this->assertStringContainsString('garan-legal-guarantee-notice-buybox', $html);
        $this->assertStringContainsString('garan-warranty-label__icon', $html);
        $this->assertStringContainsString('garan/garan-notice-buybox-icon-test.png', $html);
        $this->assertStringContainsString('>Your Warranty Rights<', $html);
        $this->assertStringContainsString('data-role="garan-legal-guarantee-notice-trigger"', $html);
        $this->assertStringContainsString('MageSuite_Garan/js/legal-guarantee-notice-modal', $html);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/show_in_buybox', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/buybox_link_text', 'Your Warranty Rights', 'store', 'default')]
    public function testHiddenWhenShowInBuyboxDisabled(): void
    {
        $product = $this->fixtures->get('product');

        $this->assertSame('', $this->renderBlock($product));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/show_in_buybox', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/buybox_link_text', 'Your Warranty Rights', 'store', 'default')]
    public function testHiddenWhenNoticeGloballyDisabled(): void
    {
        $product = $this->fixtures->get('product');

        $this->assertSame('', $this->renderBlock($product));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/show_in_buybox', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/buybox_link_text', '', 'store', 'default')]
    public function testHiddenWhenLinkTextIsEmpty(): void
    {
        $product = $this->fixtures->get('product');

        $this->assertSame('', $this->renderBlock($product));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/voluntary_label/show_on_product_page', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/show_in_buybox', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/buybox_link_text', 'Your Warranty Rights', 'store', 'default')]
    public function testHiddenWhenProductPageSurfaceDisabled(): void
    {
        $product = $this->fixtures->get('product');

        $this->assertSame('', $this->renderBlock($product));
    }
}
