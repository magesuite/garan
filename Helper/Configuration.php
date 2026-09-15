<?php

declare(strict_types=1);

namespace MageSuite\Garan\Helper;

class Configuration
{
    public const XML_PATH_IS_ENABLED = 'garan/general/is_enabled';
    public const XML_PATH_SHOW_ON_PRODUCT_PAGE = 'garan/voluntary_label/show_on_product_page';
    public const XML_PATH_SHOW_IN_CART = 'garan/voluntary_label/show_in_cart';
    public const XML_PATH_SHOW_IN_EMAIL = 'garan/voluntary_label/show_in_email';
    public const XML_PATH_VOLUNTARY_LABEL_TEMPLATE = 'garan/voluntary_label/svg_template';
    public const XML_PATH_VOLUNTARY_LABEL_IDENTIFIER_ATTRIBUTE = 'garan/voluntary_label/identifier_attribute';
    public const XML_PATH_VOLUNTARY_LABEL_BRAND_ATTRIBUTE = 'garan/voluntary_label/brand_attribute';
    public const XML_PATH_VOLUNTARY_LABEL_EXTERNAL_URL = 'garan/voluntary_label/external_url';
    public const XML_PATH_LEGAL_GUARANTEE_NOTICE_ENABLED = 'garan/legal_guarantee_notice/is_enabled';
    public const XML_PATH_LEGAL_GUARANTEE_NOTICE_IMAGE = 'garan/legal_guarantee_notice/image';
    public const XML_PATH_LEGAL_GUARANTEE_NOTICE_EXTERNAL_URL = 'garan/legal_guarantee_notice/external_url';
    public const XML_PATH_LEGAL_GUARANTEE_NOTICE_SHOW_IN_BUYBOX = 'garan/legal_guarantee_notice/show_in_buybox';
    public const XML_PATH_LEGAL_GUARANTEE_NOTICE_BUYBOX_LINK_TEXT = 'garan/legal_guarantee_notice/buybox_link_text';
    public const XML_PATH_LEGAL_GUARANTEE_NOTICE_SHOW_IN_DESCRIPTION = 'garan/legal_guarantee_notice/show_in_description';
    public const XML_PATH_LEGAL_GUARANTEE_NOTICE_SHOW_IN_TOP_BAR = 'garan/legal_guarantee_notice/show_in_top_bar';
    public const XML_PATH_LEGAL_GUARANTEE_NOTICE_SHOW_IN_CHECKOUT = 'garan/legal_guarantee_notice/show_in_checkout';
    public const XML_PATH_LEGAL_GUARANTEE_NOTICE_SHOW_IN_EMAIL = 'garan/legal_guarantee_notice/show_in_email';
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

    public function getVoluntaryLabelTemplatePath(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_VOLUNTARY_LABEL_TEMPLATE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function getVoluntaryLabelIdentifierAttributeCode(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_VOLUNTARY_LABEL_IDENTIFIER_ATTRIBUTE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getVoluntaryLabelBrandAttributeCode(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_VOLUNTARY_LABEL_BRAND_ATTRIBUTE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getVoluntaryLabelExternalUrl(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_VOLUNTARY_LABEL_EXTERNAL_URL,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function isLegalGuaranteeNoticeEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_LEGAL_GUARANTEE_NOTICE_ENABLED,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getLegalGuaranteeNoticeImage(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_LEGAL_GUARANTEE_NOTICE_IMAGE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function getLegalGuaranteeNoticeExternalUrl(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_LEGAL_GUARANTEE_NOTICE_EXTERNAL_URL,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function isLegalGuaranteeNoticeVisibleInBuybox(?int $storeId = null): bool
    {
        return $this->isLegalGuaranteeNoticeEnabled($storeId) && $this->scopeConfig->isSetFlag(
            self::XML_PATH_LEGAL_GUARANTEE_NOTICE_SHOW_IN_BUYBOX,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getLegalGuaranteeNoticeBuyboxLinkText(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_LEGAL_GUARANTEE_NOTICE_BUYBOX_LINK_TEXT,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string)$value : null;
    }

    public function isLegalGuaranteeNoticeVisibleInDescription(?int $storeId = null): bool
    {
        return $this->isLegalGuaranteeNoticeEnabled($storeId) && $this->scopeConfig->isSetFlag(
            self::XML_PATH_LEGAL_GUARANTEE_NOTICE_SHOW_IN_DESCRIPTION,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isLegalGuaranteeNoticeVisibleInTopBar(?int $storeId = null): bool
    {
        return $this->isLegalGuaranteeNoticeEnabled($storeId) && $this->scopeConfig->isSetFlag(
            self::XML_PATH_LEGAL_GUARANTEE_NOTICE_SHOW_IN_TOP_BAR,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isLegalGuaranteeNoticeVisibleInCheckout(?int $storeId = null): bool
    {
        return $this->isLegalGuaranteeNoticeEnabled($storeId) && $this->scopeConfig->isSetFlag(
            self::XML_PATH_LEGAL_GUARANTEE_NOTICE_SHOW_IN_CHECKOUT,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isLegalGuaranteeNoticeVisibleInEmail(?int $storeId = null): bool
    {
        return $this->isLegalGuaranteeNoticeEnabled($storeId) && $this->scopeConfig->isSetFlag(
            self::XML_PATH_LEGAL_GUARANTEE_NOTICE_SHOW_IN_EMAIL,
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
