<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Config\Backend;

class PdpIcon extends \Magento\Config\Model\Config\Backend\File
{
    protected function _getAllowedExtensions(): array
    {
        return ['svg', 'png', 'jpg', 'jpeg', 'gif'];
    }
}
