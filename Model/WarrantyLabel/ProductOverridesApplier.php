<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\WarrantyLabel;

class ProductOverridesApplier
{
    public function __construct(
        protected \MageSuite\Garan\Api\Data\WarrantyLabelInterfaceFactory $warrantyLabelFactory,
        protected \MageSuite\Garan\Model\Product\ImageOverrideUrlResolver $imageOverrideUrlResolver,
        protected \MageSuite\Garan\Model\WarrantyLabel\GeneratedLabelFilter $generatedLabelFilter
    ) {
    }

    public function apply(
        ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel,
        \Magento\Catalog\Api\Data\ProductInterface $product,
        int $storeId
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface {
        if ($warrantyLabel === null) {
            return null;
        }

        return $this->generatedLabelFilter->filter($this->applyOverrides($warrantyLabel, $product), $storeId);
    }

    protected function applyOverrides(
        \MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel,
        \Magento\Catalog\Api\Data\ProductInterface $product
    ): \MageSuite\Garan\Api\Data\WarrantyLabelInterface {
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
}
