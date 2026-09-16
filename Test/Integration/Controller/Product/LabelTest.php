<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Controller\Product;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class LabelTest extends \Magento\TestFramework\TestCase\AbstractController
{
    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository = null;

    protected ?\Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory = null;

    protected ?\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder $fixtureBuilder = null;

    protected array $fixtureSvgFileNames = [];

    protected function setUp(): void
    {
        parent::setUp();

        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $this->fixtureBuilder = $objectManager->get(\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder::class);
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

        parent::tearDown();
    }

    protected function createFixtureSvgTemplate(string $fileName): void
    {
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
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config(
        'garan/voluntary_label/svg_template',
        'garan-product-label-image-test.svg',
        'store',
        'default'
    )]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testReturnsRenderedSvgWhenVoluntaryTemplateConfigured(): void
    {
        $this->createFixtureSvgTemplate('garan-product-label-image-test.svg');

        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_product_label_image_svg_test', 'Product Label Image Svg Test');

        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $this->dispatch('garan/product/label/id/' . $product->getId());

        $response = $this->getResponse();

        $this->assertStringContainsString('image/svg+xml', $response->getHeader('Content-Type')->getFieldValue());
        $body = (string) $response->getBody();
        $this->assertStringContainsString('<tspan x="65" y="0">2</tspan>', $body);
        $this->assertStringContainsString('@font-face', $body);
        $this->assertStringContainsString('font-family:"Inter"', $body);
        $this->assertSame(
            \Magento\Catalog\Model\Product::CACHE_TAG . '_' . $product->getId(),
            $response->getHeader('X-Magento-Tags')->getFieldValue()
        );
        $this->assertStringContainsString('public', $response->getHeader('Cache-Control')->getFieldValue());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testRedirectsToProductOverrideImageWhenNoVoluntaryTemplateConfigured(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType(
            'garan_product_label_image_badge_test',
            'Product Label Image Badge Test'
        );

        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $product = $this->productRepository->get($product->getSku());
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
            'https://example.com/garan-badge-override.png'
        );
        $this->productRepository->save($product);

        $this->dispatch('garan/product/label/id/' . $product->getId());

        $response = $this->getResponse();

        $this->assertSame(302, $response->getHttpResponseCode());
        $this->assertStringContainsString(
            'https://example.com/garan-badge-override.png',
            (string) $response->getHeader('Location')
        );
        $this->assertSame(
            \Magento\Catalog\Model\Product::CACHE_TAG . '_' . $product->getId(),
            $response->getHeader('X-Magento-Tags')->getFieldValue()
        );
        $this->assertStringContainsString('public', $response->getHeader('Cache-Control')->getFieldValue());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config(
        'garan/voluntary_label/svg_template',
        'garan-product-label-image-override-priority-test.svg',
        'store',
        'default'
    )]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testRedirectsToProductOverrideImageEvenWhenVoluntaryTemplateConfigured(): void
    {
        $this->createFixtureSvgTemplate('garan-product-label-image-override-priority-test.svg');

        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType(
            'garan_product_label_image_override_priority_test',
            'Product Label Image Override Priority Test'
        );

        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $product = $this->productRepository->get($product->getSku());
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
            'https://example.com/garan-override-priority.png'
        );
        $this->productRepository->save($product);

        $this->dispatch('garan/product/label/id/' . $product->getId());

        $response = $this->getResponse();

        $this->assertSame(302, $response->getHttpResponseCode());
        $this->assertStringContainsString(
            'https://example.com/garan-override-priority.png',
            (string) $response->getHeader('Location')
        );
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/voluntary_label/show_on_product_page', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testRedirectsToProductOverrideImageWhenProductPageSurfaceDisabled(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType(
            'garan_product_label_image_pdp_surface_disabled_test',
            'Product Label Image PDP Surface Disabled Test'
        );

        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $product = $this->productRepository->get($product->getSku());
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
            'https://example.com/garan-pdp-surface-disabled.png'
        );
        $this->productRepository->save($product);

        $this->dispatch('garan/product/label/id/' . $product->getId());

        $response = $this->getResponse();

        $this->assertSame(302, $response->getHttpResponseCode());
        $this->assertStringContainsString(
            'https://example.com/garan-pdp-surface-disabled.png',
            (string) $response->getHeader('Location')
        );
    }

    public function testReturns404WhenProductDoesNotExist(): void
    {
        $this->dispatch('garan/product/label/id/999999999');

        $this->assertSame(404, $this->getResponse()->getHttpResponseCode());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testReturns404WhenProductHasNoLabel(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $this->dispatch('garan/product/label/id/' . $product->getId());

        $this->assertSame(404, $this->getResponse()->getHttpResponseCode());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testReturns404WhenModuleDisabled(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType(
            'garan_product_label_image_disabled_test',
            'Product Label Image Disabled Test'
        );

        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $product = $this->productRepository->get($product->getSku());
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
            'https://example.com/garan-disabled-override.png'
        );
        $this->productRepository->save($product);

        $this->dispatch('garan/product/label/id/' . $product->getId());

        $this->assertSame(404, $this->getResponse()->getHttpResponseCode());
    }
}
