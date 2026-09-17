define(['jquery', 'Magento_Ui/js/modal/modal', 'mage/translate'], function ($, modal, $t) {
    'use strict';

    var $modalInstance = null;

    function getModal() {
        if ($modalInstance) {
            return $modalInstance;
        }

        var $element = $('[data-role="garan-warranty-label-modal"]');

        if (!$element.length) {
            return null;
        }

        $element.modal({
            type: 'popup',
            modalClass: 'cs-garan-warranty-label-modal-wrapper',
            title: $t('Warranty Label'),
            responsive: true,
            innerScroll: true,
            buttons: [],
        });

        $modalInstance = $element;

        return $modalInstance;
    }

    $.widget('mgs.warrantyLabelModal', {
        _create: function () {
            this.element.on('click', this._onTriggerClick.bind(this));
        },

        _onTriggerClick: function (event) {
            var $modal = getModal();

            event.preventDefault();

            if ($modal) {
                $modal.modal('openModal');
            }
        },
    });

    return $.mgs.warrantyLabelModal;
});
