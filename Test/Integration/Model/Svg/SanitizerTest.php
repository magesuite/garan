<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Model\Svg;

class SanitizerTest extends \PHPUnit\Framework\TestCase
{
    protected ?\MageSuite\Garan\Model\Svg\Sanitizer $sanitizer = null;

    protected array $tmpFiles = [];

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->sanitizer = $objectManager->get(\MageSuite\Garan\Model\Svg\Sanitizer::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->tmpFiles as $tmpFile) {
            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }
        }

        $this->tmpFiles = [];

        parent::tearDown();
    }

    public function testSanitizeSvgFileStripsEventHandlersFromDoctypePrefixedSvg(): void
    {
        $filePath = $this->createTmpFile(
            '.svg',
            '<!DOCTYPE svg><svg xmlns="http://www.w3.org/2000/svg" onload="alert(document.domain)">'
                . '<rect width="100" height="100"/></svg>'
        );

        $this->sanitizer->sanitizeSvgFile($filePath);

        $content = file_get_contents($filePath);

        $this->assertStringNotContainsString('onload', $content);
        $this->assertStringContainsString('<svg', $content);
    }

    public function testSanitizeSvgFileRejectsContentWithoutSvgRoot(): void
    {
        $filePath = $this->createTmpFile('.svg', '<script>alert(document.domain)</script>');

        $this->expectException(\Exception::class);

        $this->sanitizer->sanitizeSvgFile($filePath);
    }

    public function testSanitizeIfSvgContentSanitizesDoctypePrefixedSvgUploadedUnderRasterExtension(): void
    {
        $filePath = $this->createTmpFile(
            '.png',
            '<!DOCTYPE svg><svg xmlns="http://www.w3.org/2000/svg" onload="alert(document.domain)">'
                . '<rect width="100" height="100"/></svg>'
        );

        $this->sanitizer->sanitizeIfSvgContent($filePath);

        $this->assertStringNotContainsString('onload', file_get_contents($filePath));
    }

    public function testSanitizeIfSvgContentLeavesGenuineRasterContentUntouched(): void
    {
        $binaryContent = "\x89PNG\r\n\x1a\nnot a real png, just binary content";
        $filePath = $this->createTmpFile('.png', $binaryContent);

        $this->sanitizer->sanitizeIfSvgContent($filePath);

        $this->assertSame($binaryContent, file_get_contents($filePath));
    }

    protected function createTmpFile(string $extension, string $content): string
    {
        $filePath = tempnam(sys_get_temp_dir(), 'garan_sanitizer_test_') . $extension;
        file_put_contents($filePath, $content);
        $this->tmpFiles[] = $filePath;

        return $filePath;
    }
}
