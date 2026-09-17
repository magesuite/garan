<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block;

#[\Magento\TestFramework\Fixture\AppArea('frontend')]
#[\Magento\TestFramework\Fixture\DbIsolation(true)]
/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class WarrantyLabelRenderingTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\View\LayoutInterface $layout = null;

    protected ?\Magento\Framework\Registry $registry = null;

    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository = null;

    protected ?\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder $fixtureBuilder = null;

    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures = null;

    protected ?\Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory = null;

    protected array $fixtureSvgFileNames = [];

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->layout = $objectManager->get(\Magento\Framework\View\LayoutInterface::class);
        $this->registry = $objectManager->get(\Magento\Framework\Registry::class);
        $this->productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $this->fixtureBuilder = $objectManager->get(\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder::class);
        $this->fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $this->mediaDirectory = $objectManager->get(\Magento\Framework\Filesystem::class)
            ->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
    }

    protected function tearDown(): void
    {
        foreach ($this->fixtureSvgFileNames as $fileName) {
            $this->mediaDirectory->delete(\MageSuite\Garan\Model\WarrantyLabel\SvgTemplateReader::UPLOAD_DIR . $fileName);
        }

        $this->fixtureSvgFileNames = [];

        $this->fixtureBuilder->rollback();
    }

    protected function createFixtureSvgTemplate(): string
    {
        $fileName = 'garan-voluntary-label-rendering-test.svg';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg">'
            . '<text class="cls-3" transform="translate(5.07 150.57)"><tspan x="0" y="0">XX</tspan></text>'
            . '<text class="cls-5" transform="translate(196.75 74.52)"><tspan x="0" y="0">Model identifier</tspan></text>'
            . '<text class="cls-5" transform="translate(6.32 74.52)">'
            . '<tspan x="0" y="0">Brand/</tspan>'
            . '<tspan class="cls-19" x="28.34" y="0">T</tspan>'
            . '<tspan class="cls-22" x="33.61" y="0">rademark</tspan>'
            . '</text>'
            . '</svg>';

        $this->mediaDirectory->writeFile(\MageSuite\Garan\Model\WarrantyLabel\SvgTemplateReader::UPLOAD_DIR . $fileName, $svg);
        $this->fixtureSvgFileNames[] = $fileName;

        return $fileName;
    }

    protected function pinToConcreteStore(): void
    {
        // The product-label index is store-scoped and only ever holds rows for concrete stores (never store 0),
        // but a non-dispatched integration test resolves the "current" store to 0. Pin it to a real store so
        // resolution through the index finds the row the fixture just wrote.
        \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->get(\Magento\Store\Model\StoreManagerInterface::class)
            ->setCurrentStore(1);
    }

    protected function getViewModel(): \MageSuite\Garan\ViewModel\WarrantyLabel
    {
        return \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class);
    }

    protected function renderTrigger(): string
    {
        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.label.warranty.test.' . uniqid()
        );
        $block->setTemplate('MageSuite_Garan::product/label/warranty.phtml');
        $block->setData('view_model', $this->getViewModel());

        return $block->toHtml();
    }

    protected function renderModal(): string
    {
        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.label.warranty-modal.test.' . uniqid()
        );
        $block->setTemplate('MageSuite_Garan::product/label/warranty-modal.phtml');
        $block->setData('view_model', $this->getViewModel());

        return $block->toHtml();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testProductPageBlockRendersResolvedWarrantyLabel(): void
    {
        $product = $this->fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_pdp_render_test', 'PDP Rendered Warranty Label');

        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);
        $this->pinToConcreteStore();

        $this->registry->register('product', $product);

        $this->assertStringContainsString('PDP Rendered Warranty Label', $this->renderTrigger());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/show_on_product_page', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testProductPageBlockRendersNothingWhenSurfaceDisabled(): void
    {
        $product = $this->fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_pdp_disabled_test', 'PDP Disabled Warranty Label');

        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);
        $this->pinToConcreteStore();

        $this->registry->unregister('product');
        $this->registry->register('product', $product);

        $this->assertSame('', $this->renderTrigger());
        $this->assertSame('', $this->renderModal());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-voluntary-label-test-sku'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/svg_template', 'garan-voluntary-label-rendering-test.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/identifier_attribute', 'sku', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/brand_attribute', 'sku', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testProductPageBlockRendersVoluntaryLabelPopupWithSubstitutedValues(): void
    {
        $this->createFixtureSvgTemplate();

        $product = $this->fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_voluntary_pdp_render_test', 'Voluntary Warranty Label');

        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);
        $this->pinToConcreteStore();

        $this->registry->unregister('product');
        $this->registry->register('product', $product);

        $triggerHtml = $this->renderTrigger();

        $this->assertStringContainsString(
            'data-mage-init=\'{"MageSuite_Garan/js/warranty-label-modal": {}}\'',
            $triggerHtml
        );

        $modalHtml = $this->renderModal();

        $this->assertStringContainsString('data-role="garan-warranty-label-modal"', $modalHtml);
        $this->assertStringContainsString('>2<', $modalHtml);
        $this->assertStringContainsString('garan-voluntary-label-test-sku', $modalHtml);
        $this->assertStringContainsString('@font-face', $modalHtml);
        $this->assertStringContainsString('font-family:"Inter"', $modalHtml);
        $this->assertStringNotContainsString('>XX<', $modalHtml);
        $this->assertStringNotContainsString('Model identifier', $modalHtml);
        $this->assertStringNotContainsString('Brand/</tspan>', $modalHtml);
        $this->assertStringContainsString(
            'href="https://europa.eu/youreurope/commercial-guarantee-durability/index.htm"',
            $modalHtml
        );
        $this->assertStringContainsString('cs-garan-warranty-label-modal__link', $modalHtml);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-voluntary-label-no-external-url-test-sku'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/svg_template', 'garan-voluntary-label-rendering-test.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/external_url', '', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testProductPageBlockOmitsExternalLinkWrapperWhenNoUrlConfigured(): void
    {
        $this->createFixtureSvgTemplate();

        $product = $this->fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_voluntary_no_url_render_test', 'No External Url Label');

        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);
        $this->pinToConcreteStore();

        $this->registry->unregister('product');
        $this->registry->register('product', $product);

        $modalHtml = $this->renderModal();

        $this->assertStringContainsString('data-role="garan-warranty-label-modal"', $modalHtml);
        $this->assertStringNotContainsString('cs-garan-warranty-label-modal__link', $modalHtml);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-voluntary-label-override-test-sku'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/svg_template', 'garan-voluntary-label-rendering-test.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testProductPageBlockRendersImageOverrideInsteadOfVoluntaryLabelSvgWhenOverrideSet(): void
    {
        $this->createFixtureSvgTemplate();

        $product = $this->fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_voluntary_override_render_test', 'Voluntary Override Label');

        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);
        $this->pinToConcreteStore();

        $product = $this->productRepository->get($product->getSku());
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
            'https://example.com/garan-voluntary-override.png'
        );
        $this->productRepository->save($product);

        $this->registry->unregister('product');
        $this->registry->register('product', $product);

        $triggerHtml = $this->renderTrigger();

        $this->assertStringContainsString(
            'data-mage-init=\'{"MageSuite_Garan/js/warranty-label-modal": {}}\'',
            $triggerHtml
        );

        $modalHtml = $this->renderModal();

        $this->assertStringContainsString('data-role="garan-warranty-label-modal"', $modalHtml);
        $this->assertStringContainsString('cs-garan-warranty-label-modal__image', $modalHtml);
        $this->assertStringContainsString('https://example.com/garan-voluntary-override.png', $modalHtml);
        $this->assertStringContainsString('cs-garan-warranty-label-modal__link', $modalHtml);
        $this->assertStringNotContainsString('<svg', $modalHtml);
    }
}
