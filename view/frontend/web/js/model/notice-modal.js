// Lazily creates and caches the single shared notice modal instance (see notice-label-modal.phtml,
// rendered once in before.body.end). Used both by the mgs.noticeLabelModal widget (static triggers,
// bound via data-mage-init) and directly by the checkout uiComponent (bound via a plain click binding,
// since data-bind="mageInit: ..." does not parse reliably inside knockout templates).
define(['jquery', 'Magento_Ui/js/modal/modal', 'mage/translate'], function ($, modal, $t) {
    'use strict';

    var $modalInstance = null;

    return {
        getModal: function () {
            if ($modalInstance) {
                return $modalInstance;
            }

            var $element = $('[data-role="garan-notice-modal"]');

            if (!$element.length) {
                return null;
            }

            $element.modal({
                type: 'popup',
                modalClass: 'cs-garan-notice-label-modal-wrapper',
                title: $t('Legal Guarantee'),
                responsive: true,
                innerScroll: true,
                buttons: [],
            });

            $modalInstance = $element;

            return $modalInstance;
        },
    };
});
