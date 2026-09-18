<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model;

class WarrantyLabelResolver implements \MageSuite\Garan\Api\WarrantyLabelResolverInterface
{
    protected array $resolvedLabels = [];

    protected array $labelTypeWarrantyLabels = [];

    public function __construct(
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository,
        protected \MageSuite\Garan\Model\ResourceModel\LabelType $labelTypeResource,
        protected \MageSuite\Garan\Model\ResourceModel\ProductLabelIndex $productLabelIndex,
        protected \MageSuite\Garan\Api\Data\WarrantyLabelInterfaceFactory $warrantyLabelFactory,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \MageSuite\Garan\Model\Product\ImageOverrideUrlResolver $imageOverrideUrlResolver,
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

        $labelTypeId = $this->resolveLabelTypeIdFromRules($product, $storeId);

        if (!$labelTypeId) {
            return $this->resolvedLabels[$cacheKey] = null;
        }

        $warrantyLabel = $this->buildWarrantyLabel($labelTypeId, $storeId);

        return $this->resolvedLabels[$cacheKey] = $this->applyProductOverrides($warrantyLabel, $product);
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
            'durationYears' => $labelType->getDurationYears(),
            'title' => $content['title'] ?: (string)$labelType->getCode(),
            'imageUrl' => null,
            'url' => $this->buildLabelUrl($content['url'] ?? null, $storeId),
        ]);
    }

    protected function applyProductOverrides(
        ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel,
        \Magento\Catalog\Api\Data\ProductInterface $product
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface {
        if ($warrantyLabel === null) {
            return null;
        }

        $imageOverride = $this->imageOverrideUrlResolver->resolve($product);
        $durationOverride = $this->resolveDurationOverride($product);
        $titleOverride = $this->resolveTitleOverride($product);

        if ($imageOverride === null && $durationOverride === null && $titleOverride === null) {
            return $warrantyLabel;
        }

        return $this->warrantyLabelFactory->create([
            'code' => $warrantyLabel->getCode(),
            'durationYears' => $durationOverride ?? $warrantyLabel->getDurationYears(),
            'title' => $titleOverride ?? $warrantyLabel->getTitle(),
            'imageUrl' => $imageOverride ?? $warrantyLabel->getImageUrl(),
            'url' => $warrantyLabel->getUrl(),
        ]);
    }

    protected function resolveDurationOverride(\Magento\Catalog\Api\Data\ProductInterface $product): ?int
    {
        $value = $product->getData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::DURATION_YEARS_OVERRIDE_ATTRIBUTE_CODE
        );

        return $value !== null && $value !== '' ? (int)$value : null;
    }

    protected function resolveTitleOverride(\Magento\Catalog\Api\Data\ProductInterface $product): ?string
    {
        $value = $product->getData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelTitleOverrideAttribute::TITLE_OVERRIDE_ATTRIBUTE_CODE
        );

        return $value !== null && $value !== '' ? (string)$value : null;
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
