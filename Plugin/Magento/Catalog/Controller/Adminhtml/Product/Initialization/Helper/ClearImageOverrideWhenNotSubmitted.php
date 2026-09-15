<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Catalog\Controller\Adminhtml\Product\Initialization\Helper;

class ClearImageOverrideWhenNotSubmitted
{
    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request
    ) {
    }

    public function afterInitialize(
        \Magento\Catalog\Controller\Adminhtml\Product\Initialization\Helper $subject,
        \Magento\Catalog\Model\Product $product
    ): \Magento\Catalog\Model\Product {
        $attributeCode = \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE;
        $postedProductData = (array) $this->request->getPost('product', []);

        if (!array_key_exists($attributeCode, $postedProductData)) {
            $product->setData($attributeCode, null);
        }

        return $product;
    }
}
