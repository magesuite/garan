<?php

declare(strict_types=1);

namespace MageSuite\Garan\ViewModel;

class WarrantyLabel implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public const PDP_ICON_MEDIA_PATH = 'garan/';

    protected array $warrantyLabelSvgCache = [];

    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot $orderItemSnapshot,
        protected \MageSuite\Garan\Helper\Configuration $configuration,
        protected \Magento\Framework\Registry $registry,
        protected \MageSuite\Garan\Model\WarrantyLabel\SvgRenderer $warrantyLabelSvgRenderer,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \MageSuite\Garan\Model\Product\ImageOverrideUrlResolver $imageOverrideUrlResolver,
        protected \MageSuite\Garan\ViewModel\NoticeLabel $noticeLabel
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->configuration->isEnabled($storeId);
    }

    public function isVisibleOnProductPage(?int $storeId = null): bool
    {
        return $this->configuration->isVisibleOnProductPage($storeId);
    }

    public function isVisibleInCart(?int $storeId = null): bool
    {
        return $this->configuration->isVisibleInCart($storeId);
    }

    public function isVisibleInEmail(?int $storeId = null): bool
    {
        return $this->configuration->isVisibleInEmail($storeId);
    }

    public function getCurrentProduct(): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        return $this->registry->registry('product');
    }

    public function getWarrantyLabelForProduct(
        int $productId,
        ?int $storeId = null
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface {
        if (!$this->isEnabled($storeId) || !$productId) {
            return null;
        }

        return $this->warrantyLabelResolver->resolve($productId, $storeId);
    }

    public function getProductWarrantyLabel(\Magento\Catalog\Api\Data\ProductInterface $product, ?int $storeId = null): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface
    {
        if (!$this->isEnabled($storeId) || !$product->getId()) {
            return null;
        }

        return $this->warrantyLabelResolver->resolveForProduct($product, $storeId);
    }

    public function getPdpIconUrl(?int $storeId = null): ?string
    {
        $icon = $this->configuration->getPdpIcon($storeId);

        if (!$icon) {
            return null;
        }

        $storeId = $storeId ?? (int)$this->storeManager->getStore()->getId();

        return $this->storeManager->getStore($storeId)->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA)
            . self::PDP_ICON_MEDIA_PATH . $icon;
    }

    public function getPdpHeadline(?int $storeId = null): ?string
    {
        return $this->configuration->getPdpHeadline($storeId);
    }

    public function isNoticeLabelVisibleInBuybox(?int $storeId = null): bool
    {
        return $this->configuration->isNoticeLabelVisibleInBuybox($storeId) && !$this->noticeLabel->isHiddenForCurrentProduct();
    }

    public function getNoticeLabelBuyboxLinkText(?int $storeId = null): ?string
    {
        return $this->configuration->getNoticeLabelBuyboxLinkText($storeId);
    }

    public function getNoticeLabelImageUrl(?int $storeId = null): ?string
    {
        return $this->noticeLabel->getImageUrl($storeId);
    }

    public function getNoticeLabelExternalUrl(?int $storeId = null): ?string
    {
        return $this->noticeLabel->getExternalUrl($storeId);
    }

    public function getWarrantyLabelSvg(): ?string
    {
        $product = $this->getCurrentProduct();

        if (!$product) {
            return null;
        }

        $productId = (int)$product->getId();

        // The trigger and its modal are rendered by two separate blocks (the modal moved to
        // before.body.end so its inline SVG/base64-font payload doesn't sit ahead of the page's real
        // content) - both call this method, so memoize per product to avoid rendering the SVG twice.
        if (array_key_exists($productId, $this->warrantyLabelSvgCache)) {
            return $this->warrantyLabelSvgCache[$productId];
        }

        $warrantyLabel = $this->getProductWarrantyLabel($product);

        if (!$warrantyLabel) {
            return $this->warrantyLabelSvgCache[$productId] = null;
        }

        return $this->warrantyLabelSvgCache[$productId] = $this->warrantyLabelSvgRenderer->render($product, $warrantyLabel);
    }

    public function getWarrantyLabelImageOverrideUrl(): ?string
    {
        $product = $this->getCurrentProduct();

        if (!$product) {
            return null;
        }

        return $this->imageOverrideUrlResolver->resolve($product);
    }

    public function getWarrantyLabelImageOverrideDimensions(): ?array
    {
        $product = $this->getCurrentProduct();

        if (!$product) {
            return null;
        }

        return $this->imageOverrideUrlResolver->resolveDimensions($product);
    }

    public function getWarrantyLabelExternalUrl(?int $storeId = null): ?string
    {
        return $this->configuration->getWarrantyLabelExternalUrl($storeId);
    }

    public function getWarrantyLabelForOrderItem(
        \Magento\Sales\Model\Order\Item $orderItem
    ): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface {
        $storeId = (int)$orderItem->getOrder()->getStoreId();

        if (!$this->isEnabled($storeId)) {
            return null;
        }

        $snapshot = $this->orderItemSnapshot->read($orderItem);

        if ($snapshot !== null) {
            return $snapshot;
        }

        return $this->getWarrantyLabelForProduct((int)$orderItem->getProductId(), $storeId);
    }
}
