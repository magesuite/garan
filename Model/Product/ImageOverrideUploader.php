<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\Product;

class ImageOverrideUploader
{
    public const UPLOAD_DIR = 'garan/product_override/';

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'gif', 'png', 'svg'];

    public function __construct(
        protected \Magento\MediaStorage\Model\File\UploaderFactory $uploaderFactory,
        protected \Magento\Framework\Filesystem $filesystem,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \Psr\Log\LoggerInterface $logger,
        protected \MageSuite\Garan\Model\Svg\Sanitizer $svgSanitizer
    ) {
    }

    public function upload(string $fileId): array
    {
        try {
            $uploader = $this->uploaderFactory->create(['fileId' => $fileId]);
            $uploader->setAllowedExtensions(self::ALLOWED_EXTENSIONS);
            $uploader->setAllowRenameFiles(true);
            $uploader->setFilesDispersion(false);

            $mediaDirectory = $this->filesystem->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
            $targetPath = $mediaDirectory->getAbsolutePath(self::UPLOAD_DIR);
            $fileName = $this->buildFileName($uploader->getFileExtension());

            $result = $uploader->save($targetPath, $fileName);

            if ($this->svgSanitizer->isSvgFile((string) $result['file'])) {
                $this->svgSanitizer->sanitizeFile(rtrim((string) $result['path'], '/') . '/' . $result['file']);
            }

            unset($result['tmp_name'], $result['path']);

            $result['url'] = $this->urlBuilder->getBaseUrl(['_type' => \Magento\Framework\UrlInterface::URL_TYPE_MEDIA])
                . self::UPLOAD_DIR . $result['file'];

            return $result;
        } catch (\Exception $exception) {
            $this->logger->error($exception->getMessage());

            throw new \Magento\Framework\Exception\LocalizedException(
                __('Could not upload the image: %1', $exception->getMessage())
            );
        }
    }

    protected function buildFileName(string $extension): string
    {
        $extension = strtolower($extension);

        return $extension !== '' ? 'garan-image-override.' . $extension : 'garan-image-override';
    }
}
