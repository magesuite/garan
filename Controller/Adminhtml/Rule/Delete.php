<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\Rule;

class Delete extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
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
        $resultRedirect = $this->resultRedirectFactory->create();
        $ruleId = (int)$this->getRequest()->getParam('rule_id');

        $rule = $this->ruleFactory->create();
        $rule->load($ruleId);

        if (!$rule->getId()) {
            $this->messageManager->addErrorMessage(__('We can\'t find a rule to delete.'));

            return $resultRedirect->setPath('*/*/index');
        }

        try {
            $rule->delete();
            $this->messageManager->addSuccessMessage(__('Warranty rule was deleted.'));
        } catch (\Exception $exception) {
            $this->messageManager->addErrorMessage(
                __('There was an error while deleting the rule: %1', $exception->getMessage())
            );
        }

        return $resultRedirect->setPath('*/*/index');
    }
}
