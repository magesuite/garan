<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\Rule;

class NewConditionHtml extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Garan::rule';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Garan\Model\RuleFactory $ruleFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): void
    {
        $formName = $this->getRequest()->getParam('form_namespace');
        $id = $this->getRequest()->getParam('id');
        $type = $this->resolveConditionType();

        if (!$type) {
            $this->getResponse()->setBody('');

            return;
        }

        $model = $this->buildConditionModel($type, $id);

        if (!$model instanceof \Magento\Rule\Model\Condition\AbstractCondition) {
            $this->getResponse()->setBody('');

            return;
        }

        $this->configureConditionModel($model, $formName);

        $this->getResponse()->setBody($model->asHtmlRecursive());
    }

    protected function resolveConditionType(): ?string
    {
        $typeArray = explode('|', str_replace('-', '/', (string)$this->getRequest()->getParam('type', '')));
        $type = $typeArray[0];

        if (!$type || !class_exists($type)) {
            return null;
        }

        if (!in_array(\Magento\Rule\Model\Condition\ConditionInterface::class, class_implements($type), true)) {
            return null;
        }

        return $type;
    }

    protected function buildConditionModel(string $type, mixed $id): \Magento\Rule\Model\Condition\AbstractCondition
    {
        $typeArray = explode('|', str_replace('-', '/', (string)$this->getRequest()->getParam('type', '')));

        $model = $this->_objectManager->create($type);
        $model->setId($id);
        $model->setType($type);
        $model->setRule($this->ruleFactory->create());
        $model->setPrefix('conditions');

        if (!empty($typeArray[1])) {
            $model->setAttribute($typeArray[1]);
        }

        return $model;
    }

    protected function configureConditionModel(\Magento\Rule\Model\Condition\AbstractCondition $model, ?string $formName): void
    {
        $model->setJsFormObject($this->getRequest()->getParam('form'));
        $model->setFormName((string)$formName);

        $requestJsFormName = $this->getRequest()->getParam('form');
        $actualJsFormName = $formName . 'rule_conditions_fieldset_';

        if ($requestJsFormName === $actualJsFormName) {
            $model->setJsFormObject($actualJsFormName);
        }
    }
}
