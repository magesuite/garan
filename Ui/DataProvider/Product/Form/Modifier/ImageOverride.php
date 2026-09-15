<?php

declare(strict_types=1);

namespace MageSuite\Garan\Ui\DataProvider\Product\Form\Modifier;

class ImageOverride implements \Magento\Ui\DataProvider\Modifier\ModifierInterface
{
    protected const META_CONFIG_PATH = 'arguments/data/config';

    public function __construct(
        protected \Magento\Catalog\Model\Locator\LocatorInterface $locator,
        protected \Magento\Framework\Stdlib\ArrayManager $arrayManager,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \Magento\Framework\Filesystem\Io\File $fileIo
    ) {
    }

    public function modifyMeta(array $meta): array
    {
        $path = $this->arrayManager->findPath(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
            $meta,
            null,
            'children'
        );

        if ($path === null) {
            return $meta;
        }

        return $this->arrayManager->merge(
            $path . '/' . self::META_CONFIG_PATH,
            $meta,
            [
                'formElement' => 'imageUploader',
                'componentType' => 'imageUploader',
                'elementTmpl' => 'ui/form/element/uploader/image',
                'previewTmpl' => 'Magento_Catalog/image-preview',
                'allowed_extensions' => implode(' ', \MageSuite\Garan\Model\Product\ImageOverrideUploader::ALLOWED_EXTENSIONS),
                'uploaderConfig' => [
                    'url' => $this->urlBuilder->getUrl('garan/product/uploadimageoverride'),
                ],
            ]
        );
    }

    public function modifyData(array $data): array
    {
        $product = $this->locator->getProduct();
        $productId = $product->getId();

        if (!$productId) {
            return $data;
        }

        $value = $product->getData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE
        );

        if (!$value || !is_string($value)) {
            return $data;
        }

        $data[$productId]['product'][\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE] = [
            [
                'file' => $value,
                'name' => (string) ($this->fileIo->getPathInfo($value)['basename'] ?? null),
                'url' => $this->buildImageUrl($value),
            ],
        ];

        return $data;
    }

    protected function buildImageUrl(string $value): string
    {
        return $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA)
            . \MageSuite\Garan\Model\Product\ImageOverrideUploader::UPLOAD_DIR . ltrim($value, '/');
    }
}
