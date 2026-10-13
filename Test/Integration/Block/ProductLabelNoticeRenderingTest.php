<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block;

#[\Magento\TestFramework\Fixture\AppArea('frontend')]
#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ProductLabelNoticeRenderingTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\View\LayoutInterface $layout = null;

    protected ?\Magento\Framework\Registry $registry = null;

    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->layout = $objectManager->get(\Magento\Framework\View\LayoutInterface::class);
        $this->registry = $objectManager->get(\Magento\Framework\Registry::class);
        $this->fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
    }

    protected function getViewModel(): \MageSuite\Garan\ViewModel\WarrantyLabel
    {
        return \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class);
    }

    protected function renderNotice(\Magento\Catalog\Api\Data\ProductInterface $product): string
    {
        $this->registry->unregister('product');
        $this->registry->register('product', $product);

        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.label.notice.test.' . uniqid()
        );
        $block->setTemplate('MageSuite_Garan::product/label/notice.phtml');
        $block->setData('view_model', $this->getViewModel());

        return $block->toHtml();
    }

    protected function renderCombinedLabel(\Magento\Catalog\Api\Data\ProductInterface $product): string
    {
        $this->registry->unregister('product');
        $this->registry->register('product', $product);

        $viewModel = $this->getViewModel();

        $parentBlock = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.label.combined.test.' . uniqid()
        );
        $parentBlock->setTemplate('MageSuite_Garan::product/label.phtml');
        $parentBlock->setData('view_model', $viewModel);

        $warrantyBlock = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.label.combined.warranty.test.' . uniqid()
        );
        $warrantyBlock->setTemplate('MageSuite_Garan::product/label/warranty.phtml');
        $warrantyBlock->setData('view_model', $viewModel);
        $parentBlock->setChild('warranty', $warrantyBlock);

        $noticeBlock = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.label.combined.notice.test.' . uniqid()
        );
        $noticeBlock->setTemplate('MageSuite_Garan::product/label/notice.phtml');
        $noticeBlock->setData('view_model', $viewModel);
        $parentBlock->setChild('notice', $noticeBlock);

        return $parentBlock->toHtml();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_buybox', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/buybox_link_text', 'Your Warranty Rights', 'store', 'default')]
    public function testShowsTriggerWithSharedModalInit(): void
    {
        $product = $this->fixtures->get('product');

        $html = $this->renderNotice($product);

        $this->assertStringContainsString('>Your Warranty Rights<', $html);
        $this->assertStringContainsString(
            'data-mage-init=\'{"MageSuite_Garan/js/notice-label-modal": {}}\'',
            $html
        );
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, ['hide_notice_label' => 1], as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_buybox', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/buybox_link_text', 'Your Warranty Rights', 'store', 'default')]
    public function testHiddenWhenProductHidesNoticeLabel(): void
    {
        $product = $this->fixtures->get('product');

        $this->assertSame('', $this->renderNotice($product));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_buybox', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/buybox_link_text', 'Your Warranty Rights', 'store', 'default')]
    public function testHiddenWhenShowInBuyboxDisabled(): void
    {
        $product = $this->fixtures->get('product');

        $this->assertSame('', $this->renderNotice($product));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_buybox', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/buybox_link_text', 'Your Warranty Rights', 'store', 'default')]
    public function testHiddenWhenNoticeGloballyDisabled(): void
    {
        $product = $this->fixtures->get('product');

        $this->assertSame('', $this->renderNotice($product));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_buybox', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/buybox_link_text', '', 'store', 'default')]
    public function testHiddenWhenLinkTextIsEmpty(): void
    {
        $product = $this->fixtures->get('product');

        $this->assertSame('', $this->renderNotice($product));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/show_on_product_page', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_buybox', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/buybox_link_text', 'Your Warranty Rights', 'store', 'default')]
    public function testShownWhenWarrantySurfaceDisabled(): void
    {
        // The notice trigger is gated by its own "Show in Buybox" setting only - it must not be hidden
        // just because the unrelated warranty label's "Show on Product Page" surface is off.
        $product = $this->fixtures->get('product');

        $html = $this->renderCombinedLabel($product);

        $this->assertStringContainsString('>Your Warranty Rights<', $html);
    }
}
