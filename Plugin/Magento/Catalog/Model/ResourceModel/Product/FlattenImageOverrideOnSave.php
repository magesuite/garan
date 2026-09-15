<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Catalog\Model\ResourceModel\Product;

class FlattenImageOverrideOnSave
{
    public function __construct(
        protected \Magento\Framework\Filesystem\Io\File $fileIo
    ) {
    }

    public function beforeSave(
        \Magento\Catalog\Model\ResourceModel\Product $subject,
        \Magento\Framework\Model\AbstractModel $object
    ): array {
        $attributeCode = \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE;
        $value = $object->getData($attributeCode);

        if (is_array($value)) {
            $object->setData($attributeCode, $this->extractFileName($value));
        }

        return [$object];
    }

    protected function extractFileName(array $value): ?string
    {
        $firstEntry = $value[0] ?? null;

        if (!is_array($firstEntry)) {
            return null;
        }

        if (!empty($firstEntry['file'])) {
            return (string) $firstEntry['file'];
        }

        if (!empty($firstEntry['url'])) {
            return (string) ($this->fileIo->getPathInfo((string) $firstEntry['url'])['basename'] ?? null);
        }

        return null;
    }
}
