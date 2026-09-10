<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\Rule;

class Edit extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Garan::rule';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Garan\Model\RuleFactory $ruleFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $ruleId = (int)$this->getRequest()->getParam('rule_id');
        $rule = $this->ruleFactory->create();
        $rule->load($ruleId);

        if ($ruleId && !$rule->getId()) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Rule does not exist.'));
        }

        $resultPage = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_PAGE);
        $resultPage->setActiveMenu('MageSuite_Garan::rule');
        $resultPage->getConfig()->getTitle()->prepend(__('Edit Warranty Rule "%1"', $rule->getName()));

        return $resultPage;
    }
}
