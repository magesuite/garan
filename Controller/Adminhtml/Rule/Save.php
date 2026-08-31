<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\Rule;

class Save extends \Magento\Backend\App\Action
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

            // Already consumed above to decide load vs. create; loadPost() would otherwise setData()
            // an empty string here, which makes the model look like an existing row to save() and
            // turns the insert into a no-op update.
            unset($data['rule_id']);

            // The condition tree widget hardcodes its field name prefix to "rule"
            // (Magento\Rule\Model\Condition\AbstractCondition::$elementName), regardless of this
            // form's own dataScope, so conditions are always posted as rule[conditions][...]. Unwrap
            // that to the flat "conditions" key loadPost() actually looks for.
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
