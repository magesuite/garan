<?php

declare(strict_types=1);

namespace MageSuite\Garan\Setup\Patch\Data;

class SaveExistingImageDimensions implements \Magento\Framework\Setup\Patch\DataPatchInterface
{
    public function __construct(
        protected \Magento\Framework\App\ResourceConnection $resourceConnection,
        protected \Magento\Eav\Model\Config $eavConfig,
        protected \MageSuite\Garan\Model\Image\SaveImageDimensions $saveImageDimensions,
        protected \MageSuite\Garan\Model\NoticeLabel\ImageDimensionsWriter $noticeLabelImageDimensionsWriter
    ) {
    }

    public function apply(): self
    {
        foreach ($this->getNoticeLabelImages() as $noticeLabelImage) {
            $this->noticeLabelImageDimensionsWriter->save((string)$noticeLabelImage['value'], (string)$noticeLabelImage['scope'], (int)$noticeLabelImage['scope_id']);
        }

        foreach ($this->getProductImageOverrides() as $image) {
            $this->saveImageDimensions->execute(sprintf('%s%s', \MageSuite\Garan\Model\Product\ImageOverrideUploader::UPLOAD_DIR, ltrim($image, '/')));
        }

        return $this;
    }

    protected function getNoticeLabelImages(): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('core_config_data'), ['scope', 'scope_id', 'value'])
            ->where('path = ?', \MageSuite\Garan\Helper\Configuration::XML_PATH_NOTICE_LABEL_IMAGE)
            ->where('value IS NOT NULL')
            ->where('value != ?', '');

        return $connection->fetchAll($select);
    }

    protected function getProductImageOverrides(): array
    {
        $attribute = $this->eavConfig->getAttribute(\Magento\Catalog\Model\Product::ENTITY, \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE);

        if (!$attribute->getId()) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->distinct()
            ->from($attribute->getBackendTable(), ['value'])
            ->where('attribute_id = ?', (int)$attribute->getId())
            ->where('value IS NOT NULL')
            ->where('value NOT IN (?)', ['', 'no_selection'])
            ->where('value NOT LIKE ?', 'http://%')
            ->where('value NOT LIKE ?', 'https://%');

        return $connection->fetchCol($select);
    }

    public static function getDependencies(): array
    {
        return [
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::class
        ];
    }

    public function getAliases(): array
    {
        return [];
    }
}
