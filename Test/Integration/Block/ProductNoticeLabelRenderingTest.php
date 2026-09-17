<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block;

#[\Magento\TestFramework\Fixture\AppArea('frontend')]
#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ProductNoticeLabelRenderingTest extends \PHPUnit\Framework\TestCase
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
            'garan.product.notice-label.test.' . uniqid()
        );
        $block->setTemplate('MageSuite_Garan::product/notice-label.phtml');
        $block->setData(
            'view_model',
            \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\NoticeLabel::class)
        );

        return $block->toHtml();
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_description', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config(
        'garan/notice_label/external_url',
        'https://europa.eu/youreurope/guarantees',
        'store',
        'default'
    )]
    public function testRendersImageWrappedInBlankTargetLinkWhenEnabledAndConfigured(): void
    {
        $html = $this->renderBlock();

        $this->assertStringContainsString('cs-garan-notice-label__image', $html);
        $this->assertStringContainsString('garan/notice_label/notice.svg', $html);
        $this->assertStringContainsString('<a href="https://europa.eu/youreurope/guarantees" target="_blank" rel="noopener">', $html);
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_description', '1', 'store', 'default')]
    public function testOmitsLinkWrapperWhenNoExternalUrlConfigured(): void
    {
        $html = $this->renderBlock();

        $this->assertStringContainsString('cs-garan-notice-label__image', $html);
        $this->assertStringNotContainsString('<a ', $html);
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    public function testRendersNothingWhenDisabled(): void
    {
        $this->assertSame('', $this->renderBlock());
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    public function testRendersNothingWhenNoImageConfigured(): void
    {
        $this->assertSame('', $this->renderBlock());
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_description', '0', 'store', 'default')]
    public function testRendersNothingWhenShowInDescriptionDisabled(): void
    {
        $this->assertSame('', $this->renderBlock());
    }
}
