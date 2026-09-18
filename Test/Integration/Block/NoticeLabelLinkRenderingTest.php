<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block;

#[\Magento\TestFramework\Fixture\AppArea('frontend')]
#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class NoticeLabelLinkRenderingTest extends \PHPUnit\Framework\TestCase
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
            'garan.header.notice-label-link.test.' . uniqid()
        );
        $block->setTemplate('MageSuite_Garan::header/notice-label-link.phtml');
        $block->setData(
            'view_model',
            \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\NoticeLabel::class)
        );

        return $block->toHtml();
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    public function testRendersLinkWithSharedModalTriggerWhenEnabledAndImageConfigured(): void
    {
        $html = $this->renderBlock();

        $this->assertStringContainsString('cs-topbar__notice-label-link', $html);
        $this->assertStringContainsString('cs-topbar__link', $html);
        $this->assertStringContainsString('>Your legal guarantee rights<', $html);
        $this->assertStringContainsString(
            'data-mage-init=\'{"MageSuite_Garan/js/notice-label-modal": {}}\'',
            $html
        );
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
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/show_in_top_bar', '0', 'store', 'default')]
    public function testRendersNothingWhenTopBarSurfaceDisabled(): void
    {
        $this->assertSame('', $this->renderBlock());
    }
}
