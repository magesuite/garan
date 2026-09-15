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

        $svg = $this->replaceDuration($svg, $warrantyLabel);
        $svg = $this->replaceIdentifier($svg, $product, $storeId);
        $svg = $this->replaceBrand($svg, $product, $storeId);

        return $this->fontEmbedder->embed($svg);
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

    // Matches the "Brand/Trademark" placeholder's <text> node by its transform attribute rather than the
    // serialized markup: svg-sanitize (run on every uploaded template) reformats whitespace between the
    // element's child <tspan> tags, so a verbatim string match against the original markup silently stops
    // matching once the template has gone through the sanitizer.
    protected function replaceBrand(string $svg, \Magento\Catalog\Api\Data\ProductInterface $product, ?int $storeId): string
    {
        $attributeCode = $this->configuration->getVoluntaryLabelBrandAttributeCode($storeId);
        $value = $this->attributeValueResolver->resolve($product, $attributeCode) ?? '';

        return $this->replaceTextNodeContent($svg, 'translate(6.32 74.52)', $value) ?? $svg;
    }

    protected function replaceTextNodeContent(string $svg, string $transform, string $value): ?string
    {
        $document = new \DOMDocument();
        $previousSetting = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($svg);
        libxml_use_internal_errors($previousSetting);

        if (!$loaded) {
            return null;
        }

        $xpath = new \DOMXPath($document);
        $textNode = $xpath->query(sprintf('//*[local-name()="text"][@transform="%s"]', $transform))->item(0);

        if (!$textNode instanceof \DOMElement) {
            return null;
        }

        foreach (iterator_to_array($textNode->childNodes) as $child) {
            $textNode->removeChild($child);
        }

        $tspan = $textNode->namespaceURI !== null
            ? $document->createElementNS($textNode->namespaceURI, 'tspan')
            : $document->createElement('tspan');
        $tspan->setAttribute('x', '0');
        $tspan->setAttribute('y', '0');
        $tspan->appendChild($document->createTextNode($value));
        $textNode->appendChild($tspan);

        return $document->saveXML($document->documentElement) ?: null;
    }
}
