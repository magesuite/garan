<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\ResourceModel;

class ImageDimensions
{
    public const TABLE_NAME = 'garan_image_dimensions';

    public function __construct(
        protected \Magento\Framework\App\ResourceConnection $resourceConnection
    ) {
    }

    public function getByPath(string $path): ?array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->getTableName(), ['width', 'height'])
            ->where('path = ?', $path);
        $row = $connection->fetchRow($select);

        if (!$row) {
            return null;
        }

        return ['width' => (int)$row['width'], 'height' => (int)$row['height']];
    }

    public function save(string $path, int $width, int $height): void
    {
        $existingDimensions = $this->getByPath($path);

        if ($existingDimensions === null) {
            $this->resourceConnection->getConnection()->insert($this->getTableName(), ['path' => $path, 'width' => $width, 'height' => $height]);

            return;
        }

        if ($existingDimensions === ['width' => $width, 'height' => $height]) {
            return;
        }

        $this->resourceConnection->getConnection()->update($this->getTableName(), ['width' => $width, 'height' => $height], ['path = ?' => $path]);
    }

    protected function getTableName(): string
    {
        return $this->resourceConnection->getTableName(self::TABLE_NAME);
    }
}
