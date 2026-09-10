<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\Rule;

class Save extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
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
        $data = $this->getRequest()->getPostValue();

        try {
            $rule = $this->ruleFactory->create();

            if (!empty($data['rule_id'])) {
                $rule->load((int)$data['rule_id']);
            }

            unset($data['rule_id']);

            if (isset($data['rule']['conditions'])) {
                $data['conditions'] = $data['rule']['conditions'];
            }
            unset($data['rule']);

            $rule->loadPost($data);
            $rule->save();

            $this->messageManager->addSuccessMessage(__('Warranty rule was saved.'));

            return $resultRedirect->setPath('*/*/edit', ['rule_id' => $rule->getId()]);
        } catch (\Exception $exception) {
            $this->messageManager->addErrorMessage(
                __('There was an error while saving the rule: %1', $exception->getMessage())
            );

            return $resultRedirect->setPath('*/*/new');
        }
    }
}
