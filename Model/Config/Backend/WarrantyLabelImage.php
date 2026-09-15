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
        protected \Magento\Framework\Filesystem\Io\File $fileIo,
        protected \Magento\Framework\Filesystem\Driver\File $fileDriver,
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

        if (!empty($file['tmp_name']) && $this->isSvgFile((string)($file['name'] ?? ''))) {
            $this->sanitizeSvgFile($file['tmp_name']);
        }

        return parent::beforeSave();
    }

    protected function isSvgFile(string $fileName): bool
    {
        return strtolower((string)($this->fileIo->getPathInfo($fileName)['extension'] ?? '')) === 'svg';
    }

    protected function sanitizeSvgFile(string $filePath): void
    {
        $dirtyContent = $this->fileDriver->fileGetContents($filePath);

        $sanitizer = new \enshrined\svgSanitize\Sanitizer();
        $sanitizer->removeRemoteReferences(true);
        $cleanContent = $sanitizer->sanitize($dirtyContent);

        if ($cleanContent === false || $cleanContent === '') {
            throw new \Magento\Framework\Exception\LocalizedException(__('The uploaded SVG file is invalid and could not be sanitized.'));
        }

        $this->fileDriver->filePutContents($filePath, $cleanContent);
    }
}
