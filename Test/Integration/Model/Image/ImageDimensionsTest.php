<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Model\Image;

#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ImageDimensionsTest extends \PHPUnit\Framework\TestCase
{
    protected const STORE_ID = 1;

    protected ?\Magento\Framework\ObjectManagerInterface $objectManager = null;

    protected ?\Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory = null;

    protected array $mediaFiles = [];

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->mediaDirectory = $this->objectManager->get(\Magento\Framework\Filesystem::class)->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
        $this->objectManager->get(\Magento\Framework\App\Config\ReinitableConfigInterface::class)->reinit();
    }

    protected function tearDown(): void
    {
        $this->deleteMediaFiles();

        parent::tearDown();
    }

    public static function tearDownAfterClass(): void
    {
        \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\Magento\Framework\App\Config\ReinitableConfigInterface::class)->reinit();

        parent::tearDownAfterClass();
    }

    public function testUploadedNoticeLabelImageDimensionsAreRenderedFromConfig(): void
    {
        $this->createNoticeLabelPng('default/garan-dimensions-test.png', 30, 20);
        $this->saveNoticeLabelImage('default/garan-dimensions-test.png', \Magento\Framework\App\Config\ScopeConfigInterface::SCOPE_TYPE_DEFAULT, 0);
        $this->deleteMediaFiles();

        $this->assertSame(['width' => 30, 'height' => 20], $this->getRenderedNoticeLabelDimensions());
    }

    public function testSvgOnStoreViewDoesNotInheritDefaultImageDimensions(): void
    {
        $this->createNoticeLabelPng('default/garan-dimensions-test.png', 30, 20);
        $this->saveNoticeLabelImage('default/garan-dimensions-test.png', \Magento\Framework\App\Config\ScopeConfigInterface::SCOPE_TYPE_DEFAULT, 0);
        $this->createNoticeLabelFile('stores/1/garan-dimensions-test.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="20"/>');

        $this->saveNoticeLabelImage('stores/1/garan-dimensions-test.svg', \Magento\Store\Model\ScopeInterface::SCOPE_STORES, self::STORE_ID);

        $this->assertNull($this->getRenderedNoticeLabelDimensions());
    }

    public function testRestoringDefaultOnStoreViewFallsBackToDefaultImageDimensions(): void
    {
        $this->createNoticeLabelPng('default/garan-dimensions-test.png', 30, 20);
        $this->saveNoticeLabelImage('default/garan-dimensions-test.png', \Magento\Framework\App\Config\ScopeConfigInterface::SCOPE_TYPE_DEFAULT, 0);
        $this->createNoticeLabelPng('stores/1/garan-dimensions-test.png', 40, 50);
        $storeViewBackendModel = $this->saveNoticeLabelImage('stores/1/garan-dimensions-test.png', \Magento\Store\Model\ScopeInterface::SCOPE_STORES, self::STORE_ID);

        $storeViewBackendModel->afterDelete();
        $this->objectManager->get(\Magento\Framework\App\Config\Storage\WriterInterface::class)->delete(\MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE, \Magento\Store\Model\ScopeInterface::SCOPE_STORES, self::STORE_ID);

        $this->assertSame(['width' => 30, 'height' => 20], $this->getRenderedNoticeLabelDimensions());
    }

    public function testSvgImageIsSkippedWithoutWarning(): void
    {
        $mediaPath = $this->createNoticeLabelFile('default/garan-dimensions-test.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="20"/>');
        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $logger->expects($this->never())->method('warning');
        $dimensionsReader = $this->objectManager->create(\MageSuite\Garan\Model\Image\DimensionsReader::class, ['logger' => $logger]);

        $this->assertNull($dimensionsReader->read($this->mediaDirectory->getAbsolutePath($mediaPath)));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'imported_product')]
    public function testPatchSavesDimensionsOfExistingImagesAndSkipsInvalidPaths(): void
    {
        $this->createNoticeLabelPng('default/garan-dimensions-test.png', 30, 20);
        $productOverridePath = $this->createPng(sprintf('%sgaran-dimensions-test-override.png', \MageSuite\Garan\Model\Product\ImageOverrideUploader::UPLOAD_DIR), 40, 50);
        $this->objectManager->get(\Magento\Framework\App\Config\Storage\WriterInterface::class)->save(\MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE, 'default/garan-dimensions-test.png');
        $this->setProductImageOverride('imported_product', '../../../../app/etc/env.php');
        $this->setProductImageOverride('product', 'garan-dimensions-test-override.png');

        $this->objectManager->create(\MageSuite\Garan\Setup\Patch\Data\SaveExistingImageDimensions::class)->apply();

        $this->assertSame(['width' => 30, 'height' => 20], $this->getRenderedNoticeLabelDimensions());
        $this->assertSame(['width' => 40, 'height' => 50], $this->objectManager->get(\MageSuite\Garan\Model\ResourceModel\ImageDimensions::class)->getByPath($productOverridePath));
    }

    protected function saveNoticeLabelImage(string $image, string $scope, int $scopeId): \MageSuite\Garan\Model\Config\Backend\WarrantyLabelImage
    {
        $this->objectManager->get(\Magento\Framework\App\Config\Storage\WriterInterface::class)->save(\MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE, $image, $scope, $scopeId);
        $backendModel = $this->objectManager->create(\MageSuite\Garan\Model\Config\Backend\WarrantyLabelImage::class);
        $backendModel->setPath(\MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE);
        $backendModel->setScope($scope);
        $backendModel->setScopeId($scopeId);
        $backendModel->setValue($image);
        $backendModel->afterSave();

        return $backendModel;
    }

    protected function getRenderedNoticeLabelDimensions(): ?array
    {
        $this->objectManager->get(\Magento\Framework\App\Config\ReinitableConfigInterface::class)->reinit();

        return $this->objectManager->create(\MageSuite\Garan\ViewModel\NoticeLabel::class)->getImageDimensions(self::STORE_ID);
    }

    protected function setProductImageOverride(string $fixtureName, string $image): void
    {
        $product = \Magento\TestFramework\Fixture\DataFixtureStorageManager::getStorage()->get($fixtureName);
        $productModel = $this->objectManager->create(\Magento\Catalog\Model\Product::class)->load($product->getId());
        $productModel->setStoreId(0);
        $productModel->setData(\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE, $image);
        $this->objectManager->get(\Magento\Catalog\Model\ResourceModel\Product::class)->saveAttribute($productModel, \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE);
    }

    protected function createNoticeLabelPng(string $image, int $width, int $height): string
    {
        return $this->createPng(sprintf('%s%s', \MageSuite\Garan\ViewModel\NoticeLabel::IMAGE_MEDIA_PATH, $image), $width, $height);
    }

    protected function createNoticeLabelFile(string $image, string $content): string
    {
        $mediaPath = sprintf('%s%s', \MageSuite\Garan\ViewModel\NoticeLabel::IMAGE_MEDIA_PATH, $image);
        $this->mediaDirectory->writeFile($mediaPath, $content);
        $this->mediaFiles[] = $mediaPath;

        return $mediaPath;
    }

    protected function createPng(string $mediaPath, int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);
        $this->mediaDirectory->writeFile($mediaPath, (string)ob_get_clean());
        $this->mediaFiles[] = $mediaPath;

        return $mediaPath;
    }

    protected function deleteMediaFiles(): void
    {
        foreach ($this->mediaFiles as $mediaFile) {
            $this->mediaDirectory->delete($mediaFile);
        }

        $this->mediaFiles = [];
    }
}
