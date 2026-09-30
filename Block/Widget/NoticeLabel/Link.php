<?php

declare(strict_types=1);

namespace MageSuite\Garan\Block\Widget\NoticeLabel;

class Link extends \Magento\Framework\View\Element\Html\Link implements \Magento\Widget\Block\BlockInterface
{
    protected $_template = 'MageSuite_Garan::widget/notice-label/link_block.phtml'; //phpcs:ignore

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        protected \MageSuite\Garan\ViewModel\NoticeLabel $noticeLabel,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getHref(): string
    {
        return '#';
    }

    public function getLabel(): string
    {
        $anchorText = trim((string)$this->getData('anchor_text'));

        if ($anchorText !== '') {
            return $anchorText;
        }

        return (string)__('Your legal guarantee rights');
    }

    protected function _toHtml(): string //phpcs:ignore
    {
        if (!$this->noticeLabel->isEnabled()) {
            return '';
        }

        if (!$this->noticeLabel->getImageUrl()) {
            return '';
        }

        return parent::_toHtml();
    }
}
