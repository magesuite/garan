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
            $this->mediaDirectory->delete(\MageSuite\Garan\Model\VoluntaryLabel\SvgTemplateReader::UPLOAD_DIR . $fileName);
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

        $this->mediaDirectory->writeFile(\MageSuite\Garan\Model\VoluntaryLabel\SvgTemplateReader::UPLOAD_DIR . $fileName, $svg);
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

        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.warranty-label.test'
        );
        $block->setTemplate('MageSuite_Garan::product/warranty-label.phtml');
        $block->setData('view_model', \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class));

        $html = $block->toHtml();

        $this->assertStringContainsString('PDP Rendered Warranty Label', $html);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/voluntary_label/show_on_product_page', '0', 'store', 'default')]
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

        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.warranty-label.disabled.test'
        );
        $block->setTemplate('MageSuite_Garan::product/warranty-label.phtml');
        $block->setData('view_model', \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class));

        $html = $block->toHtml();

        $this->assertSame('', $html);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-voluntary-label-test-sku'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/voluntary_label/svg_template', 'garan-voluntary-label-rendering-test.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/voluntary_label/identifier_attribute', 'sku', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/voluntary_label/brand_attribute', 'sku', 'store', 'default')]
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

        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.warranty-label.voluntary.test'
        );
        $block->setTemplate('MageSuite_Garan::product/warranty-label.phtml');
        $block->setData('view_model', \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class));

        $html = $block->toHtml();

        $this->assertStringContainsString('data-role="garan-voluntary-label-trigger"', $html);
        $this->assertStringContainsString('data-role="garan-voluntary-label-modal"', $html);
        $this->assertStringContainsString('MageSuite_Garan/js/voluntary-label-modal', $html);
        $this->assertStringContainsString('>2<', $html);
        $this->assertStringContainsString('garan-voluntary-label-test-sku', $html);
        $this->assertStringContainsString('@font-face', $html);
        $this->assertStringContainsString('font-family:"Inter"', $html);
        $this->assertStringNotContainsString('>XX<', $html);
        $this->assertStringNotContainsString('Model identifier', $html);
        $this->assertStringNotContainsString('Brand/</tspan>', $html);
        $this->assertStringContainsString(
            'href="https://europa.eu/youreurope/commercial-guarantee-durability/index.htm"',
            $html
        );
        $this->assertStringContainsString('garan-voluntary-label-modal-link', $html);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-voluntary-label-no-external-url-test-sku'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/voluntary_label/svg_template', 'garan-voluntary-label-rendering-test.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/voluntary_label/external_url', '', 'store', 'default')]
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

        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.warranty-label.no-external-url.test'
        );
        $block->setTemplate('MageSuite_Garan::product/warranty-label.phtml');
        $block->setData('view_model', \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class));

        $html = $block->toHtml();

        $this->assertStringContainsString('data-role="garan-voluntary-label-modal"', $html);
        $this->assertStringNotContainsString('garan-voluntary-label-modal-link', $html);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'garan-voluntary-label-override-test-sku'],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/voluntary_label/svg_template', 'garan-voluntary-label-rendering-test.svg', 'store', 'default')]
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

        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.warranty-label.voluntary.override.test'
        );
        $block->setTemplate('MageSuite_Garan::product/warranty-label.phtml');
        $block->setData('view_model', \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class));

        $html = $block->toHtml();

        $this->assertStringContainsString('data-role="garan-voluntary-label-trigger"', $html);
        $this->assertStringContainsString('data-role="garan-voluntary-label-modal"', $html);
        $this->assertStringContainsString('garan-voluntary-label-modal__image', $html);
        $this->assertStringContainsString('https://example.com/garan-voluntary-override.png', $html);
        $this->assertStringContainsString('garan-voluntary-label-modal-link', $html);
        $this->assertStringNotContainsString('<svg', $html);
    }
}
