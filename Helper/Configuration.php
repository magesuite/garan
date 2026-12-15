<?php

declare(strict_types=1);

namespace MageSuite\Garan\Helper;

class Configuration
{
    public const XML_PATH_IS_ENABLED = 'garan/general/is_enabled';
    public const XML_PATH_SHOW_ON_PRODUCT_PAGE = 'garan/warranty_label/show_on_product_page';
    public const XML_PATH_SHOW_IN_CART = 'garan/warranty_label/show_in_cart';
    public const XML_PATH_SHOW_IN_EMAIL = 'garan/warranty_label/show_in_email';
    public const XML_PATH_WARRANTY_LABEL_TEMPLATE = 'garan/warranty_label/svg_template';
    public const XML_PATH_WARRANTY_LABEL_DISABLE_GENERATOR = 'garan/warranty_label/disable_label_generator';
    public const XML_PATH_WARRANTY_LABEL_IDENTIFIER_ATTRIBUTE = 'garan/warranty_label/identifier_attribute';
    public const XML_PATH_WARRANTY_LABEL_BRAND_ATTRIBUTE = 'garan/warranty_label/brand_attribute';
    public const XML_PATH_WARRANTY_LABEL_EXTERNAL_URL = 'garan/warranty_label/external_url';
    public const XML_PATH_NOTICE_LABEL_ENABLED = 'garan/notice_label/is_enabled';
    public const XML_PATH_NOTICE_LABEL_IMAGE = 'garan/notice_label/image';
    public const XML_PATH_NOTICE_LABEL_IMAGE_WIDTH = 'garan/notice_label/image_width';
    public const XML_PATH_NOTICE_LABEL_IMAGE_HEIGHT = 'garan/notice_label/image_height';
    public const XML_PATH_NOTICE_LABEL_EXTERNAL_URL = 'garan/notice_label/external_url';
    public const XML_PATH_NOTICE_LABEL_SHOW_IN_BUYBOX = 'garan/notice_label/show_in_buybox';
    public const XML_PATH_NOTICE_LABEL_BUYBOX_LINK_TEXT = 'garan/notice_label/buybox_link_text';
    public const XML_PATH_NOTICE_LABEL_SHOW_IN_DESCRIPTION = 'garan/notice_label/show_in_description';
    public const XML_PATH_NOTICE_LABEL_SHOW_IN_TOP_BAR = 'garan/notice_label/show_in_top_bar';
    public const XML_PATH_NOTICE_LABEL_SHOW_IN_CHECKOUT = 'garan/notice_label/show_in_checkout';
    public const XML_PATH_NOTICE_LABEL_SHOW_IN_EMAIL = 'garan/notice_label/show_in_email';
    public const XML_PATH_PDP_ICON = 'garan/pdp_design/icon';
    public const XML_PATH_PDP_HEADLINE = 'garan/pdp_design/headline';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_IS_ENABLED,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isVisibleOnProductPage(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_SHOW_ON_PRODUCT_PAGE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isVisibleInCart(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_SHOW_IN_CART,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isVisibleInEmail(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_SHOW_IN_EMAIL,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getWarrantyLabelTemplatePath(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_WARRANTY_LABEL_TEMPLATE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function isWarrantyLabelGeneratorDisabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_WARRANTY_LABEL_DISABLE_GENERATOR,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getWarrantyLabelIdentifierAttributeCode(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_WARRANTY_LABEL_IDENTIFIER_ATTRIBUTE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getWarrantyLabelBrandAttributeCode(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_WARRANTY_LABEL_BRAND_ATTRIBUTE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getWarrantyLabelExternalUrl(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_WARRANTY_LABEL_EXTERNAL_URL,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function isNoticeLabelEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_NOTICE_LABEL_ENABLED,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getNoticeLabelImage(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_NOTICE_LABEL_IMAGE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function getNoticeLabelImageWidth(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(self::XML_PATH_NOTICE_LABEL_IMAGE_WIDTH, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getNoticeLabelImageHeight(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(self::XML_PATH_NOTICE_LABEL_IMAGE_HEIGHT, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getNoticeLabelExternalUrl(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_NOTICE_LABEL_EXTERNAL_URL,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function isNoticeLabelVisibleInBuybox(?int $storeId = null): bool
    {
        return $this->isNoticeLabelEnabled($storeId) && $this->scopeConfig->isSetFlag(
            self::XML_PATH_NOTICE_LABEL_SHOW_IN_BUYBOX,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getNoticeLabelBuyboxLinkText(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_NOTICE_LABEL_BUYBOX_LINK_TEXT,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function isNoticeLabelVisibleInDescription(?int $storeId = null): bool
    {
        return $this->isNoticeLabelEnabled($storeId) && $this->scopeConfig->isSetFlag(
            self::XML_PATH_NOTICE_LABEL_SHOW_IN_DESCRIPTION,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isNoticeLabelVisibleInTopBar(?int $storeId = null): bool
    {
        return $this->isNoticeLabelEnabled($storeId) && $this->scopeConfig->isSetFlag(
            self::XML_PATH_NOTICE_LABEL_SHOW_IN_TOP_BAR,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isNoticeLabelVisibleInCheckout(?int $storeId = null): bool
    {
        return $this->isNoticeLabelEnabled($storeId) && $this->scopeConfig->isSetFlag(
            self::XML_PATH_NOTICE_LABEL_SHOW_IN_CHECKOUT,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isNoticeLabelVisibleInEmail(?int $storeId = null): bool
    {
        return $this->isNoticeLabelEnabled($storeId) && $this->scopeConfig->isSetFlag(
            self::XML_PATH_NOTICE_LABEL_SHOW_IN_EMAIL,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getPdpIcon(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_PDP_ICON,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function getPdpHeadline(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_PDP_HEADLINE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }
}
