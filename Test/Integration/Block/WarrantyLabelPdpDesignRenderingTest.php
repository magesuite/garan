<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block;

#[\Magento\TestFramework\Fixture\AppArea('frontend')]
#[\Magento\TestFramework\Fixture\DbIsolation(true)]
/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class WarrantyLabelPdpDesignRenderingTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\View\LayoutInterface $layout = null;

    protected ?\Magento\Framework\Registry $registry = null;

    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository = null;

    protected ?\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder $fixtureBuilder = null;

    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures = null;

    protected ?\Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory = null;

    protected array $fixtureIconFileNames = [];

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
        foreach ($this->fixtureIconFileNames as $fileName) {
            $this->mediaDirectory->delete(\MageSuite\Garan\ViewModel\WarrantyLabel::PDP_ICON_MEDIA_PATH . $fileName);
        }

        $this->fixtureIconFileNames = [];

        $this->fixtureBuilder->rollback();
    }

    protected function createFixtureIcon(string $fileName): void
    {
        $this->mediaDirectory->writeFile(
            \MageSuite\Garan\ViewModel\WarrantyLabel::PDP_ICON_MEDIA_PATH . $fileName,
            'fixture-icon-bytes'
        );
        $this->fixtureIconFileNames[] = $fileName;
    }

    protected function createLabel(string $code, string $title): \MageSuite\Garan\Api\Data\LabelTypeInterface
    {
        return $this->fixtureBuilder->createLabelType($code, $title);
    }

    protected function assignLabelToProduct(
        \Magento\Catalog\Api\Data\ProductInterface $product,
        \MageSuite\Garan\Api\Data\LabelTypeInterface $labelType
    ): \Magento\Catalog\Api\Data\ProductInterface {
        $product = $this->productRepository->get($product->getSku());
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        return $product;
    }

    protected function renderBuybox(\Magento\Catalog\Api\Data\ProductInterface $product): string
    {
        // The product-label index is store-scoped and only ever holds rows for concrete stores (never store 0),
        // but a non-dispatched integration test resolves the "current" store to 0. Pin it to a real store so
        // resolution through the index finds the row the fixture just wrote.
        \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->get(\Magento\Store\Model\StoreManagerInterface::class)
            ->setCurrentStore(1);

        $this->registry->unregister('product');
        $this->registry->register('product', $product);

        $viewModel = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class);

        // Icon/headline are rendered by the parent label.phtml shell, shared across the warranty and
        // notice sub-blocks - wire up a real child block the same way layout XML does, so getChildHtml()
        // in the parent template resolves it.
        $parentBlock = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.label.pdp-design.test.' . uniqid()
        );
        $parentBlock->setTemplate('MageSuite_Garan::product/label.phtml');
        $parentBlock->setData('view_model', $viewModel);

        $warrantyBlock = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.label.warranty.pdp-design.test.' . uniqid()
        );
        $warrantyBlock->setTemplate('MageSuite_Garan::product/label/warranty.phtml');
        $warrantyBlock->setData('view_model', $viewModel);
        $parentBlock->setChild('warranty', $warrantyBlock);

        return $parentBlock->toHtml();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/pdp_design/icon', 'garan-pdp-icon-test.png', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testShowsConfiguredPdpIconInBuybox(): void
    {
        $this->createFixtureIcon('garan-pdp-icon-test.png');

        $product = $this->fixtures->get('product');
        $labelType = $this->createLabel('garan_pdp_icon_shown_test', 'PDP Icon Shown Test');
        $product = $this->assignLabelToProduct($product, $labelType);

        $html = $this->renderBuybox($product);

        $this->assertStringContainsString('cs-garan-warranty-label__icon', $html);
        $this->assertStringContainsString('garan/garan-pdp-icon-test.png', $html);
        $this->assertStringContainsString('PDP Icon Shown Test', $html);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testHidesIconButKeepsTextWhenNoPdpIconConfigured(): void
    {
        $product = $this->fixtures->get('product');
        $labelType = $this->createLabel('garan_pdp_icon_hidden_test', 'PDP Icon Hidden Test');
        $product = $this->assignLabelToProduct($product, $labelType);

        $html = $this->renderBuybox($product);

        $this->assertStringNotContainsString('cs-garan-warranty-label__icon', $html);
        $this->assertStringContainsString('PDP Icon Hidden Test', $html);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/pdp_design/headline', 'Our Warranty Promise', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testShowsConfiguredPdpHeadlineInBuybox(): void
    {
        $product = $this->fixtures->get('product');
        $labelType = $this->createLabel('garan_pdp_headline_shown_test', 'PDP Headline Shown Test');
        $product = $this->assignLabelToProduct($product, $labelType);

        $html = $this->renderBuybox($product);

        $this->assertStringContainsString('cs-garan-warranty-label__headline', $html);
        $this->assertStringContainsString('Our Warranty Promise', $html);
        $this->assertStringContainsString('PDP Headline Shown Test', $html);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/pdp_design/headline', '', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testHidesHeadlineButKeepsTextWhenHeadlineIsEmpty(): void
    {
        $product = $this->fixtures->get('product');
        $labelType = $this->createLabel('garan_pdp_headline_hidden_test', 'PDP Headline Hidden Test');
        $product = $this->assignLabelToProduct($product, $labelType);

        $html = $this->renderBuybox($product);

        $this->assertStringNotContainsString('cs-garan-warranty-label__headline', $html);
        $this->assertStringContainsString('PDP Headline Hidden Test', $html);
    }
}
