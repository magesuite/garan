<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Config\Backend;

class WarrantyLabelImage extends \Magento\Config\Model\Config\Backend\Image
{
    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\App\Config\ScopeConfigInterface $config,
        \Magento\Framework\App\Cache\TypeListInterface $cacheTypeList,
        \Magento\MediaStorage\Model\File\UploaderFactory $uploaderFactory,
        \Magento\Config\Model\Config\Backend\File\RequestData\RequestDataInterface $requestData,
        \Magento\Framework\Filesystem $filesystem,
        protected \MageSuite\Garan\Model\Svg\Sanitizer $svgSanitizer,
        protected \MageSuite\Garan\Model\NoticeLabel\ImageDimensions $imageDimensions,
        ?\Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        ?\Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct(
            $context,
            $registry,
            $config,
            $cacheTypeList,
            $uploaderFactory,
            $requestData,
            $filesystem,
            $resource,
            $resourceCollection,
            $data
        );
    }

    protected function _getAllowedExtensions(): array
    {
        return ['jpg', 'jpeg', 'gif', 'png', 'svg'];
    }

    public function beforeSave() //phpcs:ignore
    {
        $file = $this->getFileData();

        if (!empty($file['tmp_name'])) {
            $this->svgSanitizer->sanitizeUploadedFile((string) ($file['name'] ?? ''), $file['tmp_name']);
        }

        return parent::beforeSave();
    }

    public function afterSave() //phpcs:ignore
    {
        if ($this->isValueChanged() || $this->getFileData() !== []) {
            $this->saveImageDimensions();
        }

        return parent::afterSave();
    }

    public function afterDelete() //phpcs:ignore
    {
        $this->imageDimensions->delete((string)$this->getScope(), (int)$this->getScopeId());

        return parent::afterDelete();
    }

    protected function saveImageDimensions(): void
    {
        $image = (string)$this->getValue();

        if ($image === '') {
            $this->imageDimensions->delete((string)$this->getScope(), (int)$this->getScopeId());

            return;
        }

        $this->imageDimensions->save($image, (string)$this->getScope(), (int)$this->getScopeId());
    }
}
