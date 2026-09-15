<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\VoluntaryLabel;

class FontEmbedder
{
    public const MEDIA_DIRECTORY = '/garan/fonts/inter/';

    protected const FONT_FACES = [
        [
            'file' => 'inter-v20-latin.woff2',
            'unicodeRange' => 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308,'
                . ' U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD',
        ],
        [
            'file' => 'inter-v20-latin-ext.woff2',
            'unicodeRange' => 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308,'
                . ' U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113,'
                . ' U+2C60-2C7F, U+A720-A7FF',
        ],
    ];

    protected \Magento\Framework\Filesystem\Directory\ReadInterface $mediaDirectory;

    public function __construct(
        protected \Magento\Framework\Filesystem\Driver\File $fileDriver,
        protected \Psr\Log\LoggerInterface $logger,
        \Magento\Framework\Filesystem $filesystem
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
    }

    public function embed(string $svg): string
    {
        $fontFaceCss = $this->buildFontFaceCss();

        if ($fontFaceCss === '') {
            return $svg;
        }

        $result = preg_replace('/(<svg[^>]*>)/', '$1<style>' . $fontFaceCss . '</style>', $svg, 1);

        return $result ?? $svg;
    }

    protected function buildFontFaceCss(): string
    {
        $css = '';

        foreach (self::FONT_FACES as $fontFace) {
            $base64 = $this->readFontAsBase64($fontFace['file']);

            if ($base64 === null) {
                continue;
            }

            $css .= sprintf(
                '@font-face{font-family:"Inter";font-style:normal;font-weight:100 900;'
                . 'src:url(data:font/woff2;base64,%s) format("woff2");unicode-range:%s;}',
                $base64,
                $fontFace['unicodeRange']
            );
        }

        return $css;
    }

    protected function readFontAsBase64(string $fileName): ?string
    {
        $path = $this->mediaDirectory->getAbsolutePath(self::MEDIA_DIRECTORY . $fileName);

        if (!$this->fileDriver->isExists($path)) {
            $this->logger->warning(sprintf('Garan Inter font file is missing on disk: %s', $path));

            return null;
        }

        return base64_encode($this->fileDriver->fileGetContents($path));
    }
}
