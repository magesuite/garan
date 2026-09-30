<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block\Widget;

#[\Magento\TestFramework\Fixture\AppArea('frontend')]
#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class NoticeLabelLinkWidgetRenderingTest extends \PHPUnit\Framework\TestCase
{
    protected const MODAL_TRIGGER = 'data-mage-init=\'{"MageSuite_Garan/js/notice-label-modal": {}}\'';

    protected ?\Magento\Framework\View\LayoutInterface $layout = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->layout = $objectManager->get(\Magento\Framework\View\LayoutInterface::class);
    }

    protected function renderWidget(array $data = [], ?string $template = null): string
    {
        $block = $this->layout->createBlock(
            \MageSuite\Garan\Block\Widget\NoticeLabel\Link::class,
            'garan.widget.notice-label-link.test.' . uniqid()
        );

        if ($template !== null) {
            $block->setTemplate($template);
        }

        $block->addData($data);

        return $block->toHtml();
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    public function testRendersModalTriggerWithDefaultAnchorTextWhenEnabled(): void
    {
        $html = $this->renderWidget();

        $this->assertStringContainsString('block-garan-notice-label-link', $html);
        $this->assertStringContainsString('href="#"', $html);
        $this->assertStringContainsString('>Your legal guarantee rights<', $html);
        $this->assertStringContainsString(self::MODAL_TRIGGER, $html);
        $this->assertStringNotContainsString('title=', $html);
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    public function testFallsBackToBlockTemplateWhenNoTemplateSelected(): void
    {
        $html = $this->renderWidget();

        $this->assertStringContainsString(self::MODAL_TRIGGER, $html);
        $this->assertStringNotContainsString('<li>', $html);
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    public function testUsesAnchorTextAndTitleWhenProvided(): void
    {
        $html = $this->renderWidget(['anchor_text' => 'Read your rights', 'title' => 'Legal guarantee']);

        $this->assertStringContainsString('>Read your rights<', $html);
        $this->assertStringContainsString('title="Legal guarantee"', $html);
        $this->assertStringNotContainsString('Your legal guarantee rights', $html);
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    public function testRendersInlineTemplateVariant(): void
    {
        $html = $this->renderWidget([], 'MageSuite_Garan::widget/notice-label/link_inline.phtml');

        $this->assertStringContainsString('block-garan-notice-label-link-inline', $html);
        $this->assertStringContainsString(self::MODAL_TRIGGER, $html);
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/image', 'notice.svg', 'store', 'default')]
    public function testRendersNothingWhenDisabled(): void
    {
        $this->assertSame('', $this->renderWidget());
    }

    #[\Magento\TestFramework\Fixture\Config('garan/notice_label/is_enabled', '1', 'store', 'default')]
    public function testRendersNothingWhenNoImageConfigured(): void
    {
        $this->assertSame('', $this->renderWidget());
    }
}
