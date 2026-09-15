<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\VoluntaryLabel;

class SvgRenderer
{
    public function __construct(
        protected \MageSuite\Garan\Model\VoluntaryLabel\SvgTemplateReader $svgTemplateReader,
        protected \MageSuite\Garan\Model\Product\AttributeValueResolver $attributeValueResolver,
        protected \MageSuite\Garan\Helper\Configuration $configuration,
        protected \Magento\Framework\Escaper $escaper,
        protected \MageSuite\Garan\Model\VoluntaryLabel\FontEmbedder $fontEmbedder
    ) {
    }

    public function render(
        \Magento\Catalog\Api\Data\ProductInterface $product,
        \MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel,
        ?int $storeId = null
    ): ?string {
        $svg = $this->svgTemplateReader->read($storeId);

        if ($svg === null) {
            return null;
        }

        $svg = $this->substitutePlaceholders($svg, $product, $warrantyLabel, $storeId);

        return $this->fontEmbedder->embed($svg);
    }

    protected function substitutePlaceholders(
        string $svg,
        \Magento\Catalog\Api\Data\ProductInterface $product,
        \MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel,
        ?int $storeId
    ): string {
        $svg = $this->replaceDuration($svg, $warrantyLabel);
        $svg = $this->replaceIdentifier($svg, $product, $storeId);
        $svg = $this->replaceBrand($svg, $product, $storeId);

        return $svg;
    }

    protected function replaceDuration(string $svg, \MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel): string
    {
        $duration = $warrantyLabel->getDurationYears();
        $value = $duration !== null ? (string)$duration : '';
        $x = $duration !== null && $duration < 10 ? '65' : '0';

        return str_replace(
            '<tspan x="0" y="0">XX</tspan>',
            '<tspan x="' . $x . '" y="0">' . $this->escaper->escapeHtml($value) . '</tspan>',
            $svg
        );
    }

    protected function replaceIdentifier(string $svg, \Magento\Catalog\Api\Data\ProductInterface $product, ?int $storeId): string
    {
        $attributeCode = $this->configuration->getVoluntaryLabelIdentifierAttributeCode($storeId);
        $value = $this->attributeValueResolver->resolve($product, $attributeCode) ?? '';

        return str_replace('Model identifier', $this->escaper->escapeHtml($value), $svg);
    }

    protected function replaceBrand(string $svg, \Magento\Catalog\Api\Data\ProductInterface $product, ?int $storeId): string
    {
        $attributeCode = $this->configuration->getVoluntaryLabelBrandAttributeCode($storeId);
        $value = $this->attributeValueResolver->resolve($product, $attributeCode) ?? '';

        $originalBlock = '<text class="cls-5" transform="translate(6.32 74.52)">'
            . '<tspan x="0" y="0">Brand/</tspan>'
            . '<tspan class="cls-19" x="28.34" y="0">T</tspan>'
            . '<tspan class="cls-22" x="33.61" y="0">rademark</tspan>'
            . '</text>';

        $replacementBlock = '<text class="cls-5" transform="translate(6.32 74.52)">'
            . '<tspan x="0" y="0">' . $this->escaper->escapeHtml($value) . '</tspan>'
            . '</text>';

        return str_replace($originalBlock, $replacementBlock, $svg);
    }
}
