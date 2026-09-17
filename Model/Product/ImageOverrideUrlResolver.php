<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Product;

class ImageOverrideUrlResolver
{
    protected \Magento\Framework\Filesystem\Directory\ReadInterface $mediaDirectory;

    public function __construct(
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \MageSuite\Garan\Model\Image\DimensionsReader $dimensionsReader,
        \Magento\Framework\Filesystem $filesystem
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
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

    // Only ever returns dimensions for a locally-uploaded override - an admin can also set this
    // attribute to an arbitrary external URL, and reading that would mean an outbound HTTP request
    // during page render (latency, SSRF risk), so it's skipped entirely rather than fetched.
    public function resolveDimensions(\Magento\Catalog\Api\Data\ProductInterface $product): ?array
    {
        $value = $this->getAttributeValue($product);

        if ($value === null || $this->hasScheme($value)) {
            return null;
        }

        $path = $this->mediaDirectory->getAbsolutePath(
            \MageSuite\Garan\Model\Product\ImageOverrideUploader::UPLOAD_DIR . ltrim($value, '/')
        );

        return $this->dimensionsReader->read($path);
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
