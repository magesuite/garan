<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\LabelType;

class ImageUploader
{
    /**
     * SVG is deliberately excluded: this uploader has no sanitizer, and the uploaded file is later
     * linkable directly (Model/WarrantyLabelResolver::buildLabelUrl(), rendered as an <a href> in
     * product/warranty-label.phtml) - direct navigation to an attacker-controlled SVG document, unlike
     * an <img>-embedded one, executes any <script> it contains as storefront-origin stored XSS.
     */
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'gif', 'png'];

    public function __construct(
        protected \Magento\MediaStorage\Model\File\UploaderFactory $uploaderFactory,
        protected \Magento\Framework\Filesystem $filesystem,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \Magento\Framework\Filter\FilterManager $filterManager,
        protected \Magento\Framework\Filesystem\Io\File $file,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Psr\Log\LoggerInterface $logger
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
            $targetPath = $mediaDirectory->getAbsolutePath(\MageSuite\Garan\Model\WarrantyLabelResolver::IMAGE_MEDIA_PATH);
            $fileName = $this->buildSlugifiedFileName((string)($this->request->getFiles($fileId)['name'] ?? ''));

            $result = $uploader->save($targetPath, $fileName);
            unset($result['tmp_name'], $result['path']);

            $result['url'] = $this->urlBuilder->getBaseUrl(['_type' => \Magento\Framework\UrlInterface::URL_TYPE_MEDIA])
                . \MageSuite\Garan\Model\WarrantyLabelResolver::IMAGE_MEDIA_PATH . $result['file'];

            return $result;
        } catch (\Exception $exception) {
            $this->logger->error($exception->getMessage());

            throw new \Magento\Framework\Exception\LocalizedException(
                __('Could not upload the label image: %1', $exception->getMessage())
            );
        }
    }

    protected function buildSlugifiedFileName(string $originalFileName): string
    {
        $pathInfo = $this->file->getPathInfo($originalFileName);
        $extension = strtolower((string)($pathInfo['extension'] ?? ''));
        $slug = $this->filterManager->translitUrl((string)($pathInfo['filename'] ?? ''));

        if ($slug === '') {
            $slug = 'label';
        }

        return $extension !== '' ? $slug . '.' . $extension : $slug;
    }
}
