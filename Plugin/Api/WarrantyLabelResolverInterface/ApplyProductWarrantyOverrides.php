<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Api\WarrantyLabelResolverInterface;

class ApplyProductWarrantyOverrides
{
    public function __construct(
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \MageSuite\Garan\Model\Product\ImageOverrideUrlResolver $imageOverrideUrlResolver,
        protected \MageSuite\Garan\Api\Data\WarrantyLabelInterfaceFactory $warrantyLabelFactory,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function afterResolve(
        \MageSuite\Garan\Api\WarrantyLabelResolverInterface $subject,
        ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface $result,
        int $productId,
        ?int $storeId = null
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface {
        if ($result === null) {
            return null;
        }

        $product = $this->loadProduct($productId, $storeId);

        return $product !== null ? $this->applyOverrides($result, $product) : $result;
    }

    public function afterResolveForProduct(
        \MageSuite\Garan\Api\WarrantyLabelResolverInterface $subject,
        ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface $result,
        \Magento\Catalog\Api\Data\ProductInterface $product
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface {
        return $this->applyOverrides($result, $product);
    }

    protected function loadProduct(int $productId, ?int $storeId): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        try {
            return $this->productRepository->getById($productId, false, $storeId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            $this->logger->warning($exception->getMessage());

            return null;
        }
    }

    protected function applyOverrides(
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
}
