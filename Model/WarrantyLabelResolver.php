<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model;

class WarrantyLabelResolver implements \MageSuite\Garan\Api\WarrantyLabelResolverInterface
{
    public const IMAGE_MEDIA_PATH = 'garan/label_type/';

    protected array $resolvedLabels = [];

    protected array $labelTypeWarrantyLabels = [];

    public function __construct(
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository,
        protected \MageSuite\Garan\Model\ResourceModel\LabelType $labelTypeResource,
        protected \MageSuite\Garan\Model\ResourceModel\ProductLabelIndex $productLabelIndex,
        protected \MageSuite\Garan\Api\Data\WarrantyLabelInterfaceFactory $warrantyLabelFactory,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function resolve(int $productId, ?int $storeId = null): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface
    {
        $storeId = $storeId ?? (int)$this->storeManager->getStore()->getId();
        $cacheKey = $this->buildCacheKey($productId, $storeId);

        if (array_key_exists($cacheKey, $this->resolvedLabels)) {
            return $this->resolvedLabels[$cacheKey];
        }

        $product = $this->loadProduct($productId, $storeId);

        if (array_key_exists($cacheKey, $this->resolvedLabels)) {
            return $this->resolvedLabels[$cacheKey];
        }

        if (!$product) {
            return $this->resolvedLabels[$cacheKey] = null;
        }

        return $this->resolveForProduct($product, $storeId);
    }

    public function resolveForProduct(
        \Magento\Catalog\Api\Data\ProductInterface $product,
        ?int $storeId = null
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface {
        $storeId = $storeId ?? (int)$this->storeManager->getStore()->getId();
        $cacheKey = $this->buildCacheKey((int)$product->getId(), $storeId);

        if (array_key_exists($cacheKey, $this->resolvedLabels)) {
            return $this->resolvedLabels[$cacheKey];
        }

        $labelTypeId = $this->resolveLabelTypeIdFromOverride($product)
            ?? $this->resolveLabelTypeIdFromRules($product, $storeId);

        if (!$labelTypeId) {
            return $this->resolvedLabels[$cacheKey] = null;
        }

        return $this->resolvedLabels[$cacheKey] = $this->buildWarrantyLabel($labelTypeId, $storeId);
    }

    public function forgetProduct(int $productId): void
    {
        $prefix = $productId . '_';

        foreach (array_keys($this->resolvedLabels) as $cacheKey) {
            if (str_starts_with((string)$cacheKey, $prefix)) {
                unset($this->resolvedLabels[$cacheKey]);
            }
        }
    }

    protected function buildCacheKey(int $id, int $storeId): string
    {
        return sprintf('%s_%s', $id, $storeId);
    }

    protected function loadProduct(int $productId, int $storeId): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        try {
            return $this->productRepository->getById($productId, false, $storeId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            $this->logger->warning($exception->getMessage());

            return null;
        }
    }

    protected function resolveLabelTypeIdFromOverride(\Magento\Catalog\Api\Data\ProductInterface $product): ?int
    {
        $attributeValue = $product->getData(\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelAttribute::ATTRIBUTE_CODE);

        return $attributeValue ? (int)$attributeValue : null;
    }

    protected function resolveLabelTypeIdFromRules(\Magento\Catalog\Api\Data\ProductInterface $product, int $storeId): ?int
    {
        return $this->productLabelIndex->getLabelTypeId((int)$product->getId(), $storeId);
    }

    protected function buildWarrantyLabel(int $labelTypeId, int $storeId): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface
    {
        $cacheKey = $this->buildCacheKey($labelTypeId, $storeId);

        if (array_key_exists($cacheKey, $this->labelTypeWarrantyLabels)) {
            return $this->labelTypeWarrantyLabels[$cacheKey];
        }

        return $this->labelTypeWarrantyLabels[$cacheKey] = $this->loadWarrantyLabel($labelTypeId, $storeId);
    }

    protected function loadWarrantyLabel(int $labelTypeId, int $storeId): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface
    {
        try {
            $labelType = $this->labelTypeRepository->getById($labelTypeId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            $this->logger->warning($exception->getMessage());

            return null;
        }

        if (!$labelType->isActive()) {
            return null;
        }

        $content = $this->labelTypeResource->getContentForStore($labelTypeId, $storeId);

        return $this->warrantyLabelFactory->create([
            'code' => $labelType->getCode(),
            'category' => $labelType->getCategory(),
            'durationMonths' => $labelType->getDurationMonths(),
            'title' => $content['title'] ?: (string)$labelType->getCode(),
            'imageUrl' => $this->buildImageUrl($content['image'], $storeId),
            'url' => $this->buildLabelUrl($content['url'] ?? null, $storeId),
        ]);
    }

    protected function buildImageUrl(?string $image, int $storeId): ?string
    {
        if (!$image) {
            return null;
        }

        return $this->storeManager->getStore($storeId)->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA)
            . self::IMAGE_MEDIA_PATH . $image;
    }

    protected function buildLabelUrl(?string $url, int $storeId): ?string
    {
        if (!$url) {
            return null;
        }

        if ($this->hasScheme($url)) {
            return $url;
        }

        if ($this->isWwwPrefixed($url)) {
            return 'https://' . $url;
        }

        return rtrim($this->storeManager->getStore($storeId)->getBaseUrl(), '/') . '/' . ltrim($url, '/');
    }

    protected function hasScheme(string $url): bool
    {
        return str_starts_with($url, 'https://') || str_starts_with($url, 'http://');
    }

    protected function isWwwPrefixed(string $url): bool
    {
        return str_starts_with($url, 'www.');
    }
}
