<?php

declare(strict_types=1);

namespace MageSuite\Garan\Block\Rule\Fieldset;

class Conditions extends \Magento\Backend\Block\Widget\Form\Generic
{
    protected $_nameInLayout = 'conditions_serialized'; // phpcs:ignore

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        protected \Magento\Rule\Block\Conditions $conditions,
        protected \MageSuite\Garan\Model\RuleFactory $ruleFactory,
        protected \Magento\Backend\Block\Widget\Form\Renderer\Fieldset $rendererFieldset,
        array $data = []
    ) {
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _prepareForm(): self
    {
        $rule = $this->ruleFactory->create();

        if ($this->getRequest()->getParam('rule_id')) {
            $rule->load($this->getRequest()->getParam('rule_id'));
        }

        $form = $this->addConditionsFieldsetToForm($rule);

        $this->setForm($form);

        return parent::_prepareForm();
    }

    protected function addConditionsFieldsetToForm(\MageSuite\Garan\Model\Rule $rule): \Magento\Framework\Data\Form
    {
        $formName = 'garan_rule_form';

        $conditionsFieldSetId = $rule->getConditionsFieldSetId($formName);

        $newChildUrl = $this->getUrl(
            sprintf('garan/rule/newConditionHtml/form/%s', $conditionsFieldSetId),
            ['form_namespace' => $formName]
        );

        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('rule_');

        $renderer = $this->rendererFieldset
            ->setTemplate('Magento_CatalogRule::promo/fieldset.phtml')
            ->setNewChildUrl($newChildUrl)
            ->setFieldSetId($conditionsFieldSetId);

        $fieldset = $form->addFieldset('conditions_serialized', [])->setRenderer($renderer);

        $fieldset->addField(
            'conditions',
            'text',
            [
                'name' => 'conditions',
                'label' => __('Conditions'),
                'title' => __('Conditions'),
                'required' => true,
                'data-form-part' => $formName,
            ]
        )->setRule($rule)->setRenderer($this->conditions);

        $form->setValues($rule->getData());
        $this->setConditionFormName($rule->getConditions(), $formName, $conditionsFieldSetId);

        return $form;
    }

    protected function setConditionFormName(\Magento\Rule\Model\Condition\AbstractCondition $conditions, string $formName, string $jsFormName): void
    {
        $conditions->setFormName($formName);
        $conditions->setJsFormObject($jsFormName);

        if (!is_array($conditions->getConditions())) {
            return;
        }

        foreach ($conditions->getConditions() as $condition) {
            $this->setConditionFormName($condition, $formName, $jsFormName);
        }
    }

    public function getTabClass(): ?string
    {
        return null;
    }

    public function getTabUrl(): ?string
    {
        return null;
    }

    public function isAjaxLoaded(): bool
    {
        return false;
    }

    public function getTabLabel(): \Magento\Framework\Phrase
    {
        return __('Conditions');
    }

    public function getTabTitle(): \Magento\Framework\Phrase
    {
        return __('Conditions');
    }

    public function canShowTab(): bool
    {
        return true;
    }

    public function isHidden(): bool
    {
        return false;
    }
}
