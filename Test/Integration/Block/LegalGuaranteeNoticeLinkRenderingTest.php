<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block;

#[\Magento\TestFramework\Fixture\AppArea('frontend')]
#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class LegalGuaranteeNoticeLinkRenderingTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\View\LayoutInterface $layout = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->layout = $objectManager->get(\Magento\Framework\View\LayoutInterface::class);
    }

    protected function renderBlock(): string
    {
        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.header.legal-guarantee-notice-link.test.' . uniqid()
        );
        $block->setTemplate('MageSuite_Garan::header/legal-guarantee-notice-link.phtml');
        $block->setData(
            'view_model',
            \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\LegalGuaranteeNotice::class)
        );

        return $block->toHtml();
    }

    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/image', 'notice.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config(
        'garan/legal_guarantee_notice/external_url',
        'https://europa.eu/youreurope/guarantees',
        'store',
        'default'
    )]
    public function testRendersLinkAndPopupWhenEnabledAndImageConfigured(): void
    {
        $html = $this->renderBlock();

        $this->assertStringContainsString('garan-legal-guarantee-notice-link', $html);
        $this->assertStringContainsString('cs-topbar__link', $html);
        $this->assertStringContainsString('>Your legal guarantee rights<', $html);
        $this->assertStringContainsString('garan/legal_guarantee_notice/notice.svg', $html);
        $this->assertStringContainsString('href="https://europa.eu/youreurope/guarantees"', $html);
        $this->assertStringContainsString('garan-legal-guarantee-notice-modal-link', $html);
    }

    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/image', 'notice.svg', 'store', 'default')]
    public function testRendersNothingWhenDisabled(): void
    {
        $this->assertSame('', $this->renderBlock());
    }

    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    public function testRendersNothingWhenNoImageConfigured(): void
    {
        $this->assertSame('', $this->renderBlock());
    }

    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/image', 'notice.svg', 'store', 'default')]
    public function testOmitsExternalLinkWrapperWhenNoUrlConfigured(): void
    {
        $html = $this->renderBlock();

        $this->assertStringContainsString('garan/legal_guarantee_notice/notice.svg', $html);
        $this->assertStringNotContainsString('garan-legal-guarantee-notice-modal-link', $html);
    }

    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/image', 'notice.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/legal_guarantee_notice/show_in_top_bar', '0', 'store', 'default')]
    public function testRendersNothingWhenTopBarSurfaceDisabled(): void
    {
        $this->assertSame('', $this->renderBlock());
    }
}
