<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Config\Backend;

class WarrantyLabelImage extends \Magento\Config\Model\Config\Backend\Image
{
    protected function _getAllowedExtensions(): array
    {
        return ['jpg', 'jpeg', 'gif', 'png', 'svg'];
    }

    public function beforeSave()
    {
        $file = $this->getFileData();

        if (!empty($file['tmp_name']) && $this->isSvgFile((string)($file['name'] ?? ''))) {
            $this->sanitizeSvgFile($file['tmp_name']);
        }

        return parent::beforeSave();
    }

    protected function isSvgFile(string $fileName): bool
    {
        return strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) === 'svg';
    }

    protected function sanitizeSvgFile(string $filePath): void
    {
        $dirtyContent = file_get_contents($filePath);

        if ($dirtyContent === false) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The uploaded SVG file could not be read.'));
        }

        $sanitizer = new \enshrined\svgSanitize\Sanitizer();
        $sanitizer->removeRemoteReferences(true);
        $cleanContent = $sanitizer->sanitize($dirtyContent);

        if ($cleanContent === false || $cleanContent === '') {
            throw new \Magento\Framework\Exception\LocalizedException(__('The uploaded SVG file is invalid and could not be sanitized.'));
        }

        file_put_contents($filePath, $cleanContent);
    }
}
