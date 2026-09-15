<?php

declare(strict_types=1);

namespace MageSuite\Garan\Setup\Patch\Data;

class CopyVoluntaryLabelFonts implements \Magento\Framework\Setup\Patch\DataPatchInterface
{
    protected const string SOURCE_DIRECTORY = 'view/frontend/web/fonts/inter/';

    protected const array FONT_FILE_NAMES = [
        'inter-v20-latin.woff2',
        'inter-v20-latin-ext.woff2',
    ];

    public function __construct(
        protected \Magento\Framework\Setup\ModuleDataSetupInterface $moduleDataSetup,
        protected \Magento\Framework\Filesystem $filesystem,
        protected \Magento\Framework\Filesystem\Driver\File $fileDriver,
        protected \Magento\Framework\Component\ComponentRegistrarInterface $componentRegistrar
    ) {
    }

    public function apply(): void
    {
        $connection = $this->moduleDataSetup->getConnection();
        $connection->startSetup();

        $this->copyFontFiles();

        $connection->endSetup();
    }

    protected function copyFontFiles(): void
    {
        $sourceDirectory = rtrim(
            (string) $this->componentRegistrar->getPath(
                \Magento\Framework\Component\ComponentRegistrar::MODULE,
                'MageSuite_Garan'
            ),
            '/'
        ) . '/' . self::SOURCE_DIRECTORY;

        $mediaDirectory = $this->filesystem->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

        foreach (self::FONT_FILE_NAMES as $fileName) {
            $sourcePath = $sourceDirectory . $fileName;

            if (!$this->fileDriver->isExists($sourcePath)) {
                continue;
            }

            $mediaDirectory->writeFile(
                \MageSuite\Garan\Model\VoluntaryLabel\FontEmbedder::MEDIA_DIRECTORY . $fileName,
                $this->fileDriver->fileGetContents($sourcePath)
            );
        }
    }

    public function getAliases(): array
    {
        return [];
    }

    public static function getDependencies(): array
    {
        return [];
    }
}
