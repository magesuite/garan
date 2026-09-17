<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Image;

class DimensionsReader
{
    public function __construct(
        protected \Magento\Framework\Filesystem\Driver\File $fileDriver
    ) {
    }

    public function read(string $absolutePath): ?array
    {
        if (!$this->fileDriver->isExists($absolutePath)) {
            return null;
        }

        $size = @getimagesize($absolutePath);

        if ($size === false || !$size[0] || !$size[1]) {
            return null;
        }

        return ['width' => (int) $size[0], 'height' => (int) $size[1]];
    }
}
