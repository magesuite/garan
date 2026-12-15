<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Product;

class ImageOverrideUrlResolver
{
    public function __construct(
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \MageSuite\Garan\Model\ResourceModel\ImageDimensions $imageDimensions
    ) {
    }

    public function resolve(\Magento\Catalog\Api\Data\ProductInterface $product): ?string
    {
        $value = $this->getAttributeValue($product);

        if ($value === null) {
            return null;
        }

        if ($this->hasScheme($value)) {
            return $value;
        }

        return sprintf(
            '%s%s%s',
            $this->urlBuilder->getBaseUrl(['_type' => \Magento\Framework\UrlInterface::URL_TYPE_MEDIA]),
            \MageSuite\Garan\Model\Product\ImageOverrideUploader::UPLOAD_DIR,
            ltrim($value, '/')
        );
    }

    public function resolveDimensions(\Magento\Catalog\Api\Data\ProductInterface $product): ?array
    {
        $value = $this->getAttributeValue($product);

        if ($value === null || $this->hasScheme($value)) {
            return null;
        }

        return $this->imageDimensions->getByPath(sprintf('%s%s', \MageSuite\Garan\Model\Product\ImageOverrideUploader::UPLOAD_DIR, ltrim($value, '/')));
    }

    protected function getAttributeValue(\Magento\Catalog\Api\Data\ProductInterface $product): ?string
    {
        $value = $product->getData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE
        );

        return $value && $value !== 'no_selection' ? $value : null;
    }

    protected function hasScheme(string $url): bool
    {
        return str_starts_with($url, 'https://') || str_starts_with($url, 'http://');
    }
}
