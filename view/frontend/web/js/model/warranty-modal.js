// Lazily creates and caches the shared warranty label modal instance (see
// product/label/warranty-modal.phtml, rendered in before.body.end on the product page).
define(['jquery', 'Magento_Ui/js/modal/modal', 'mage/translate'], function ($, modal, $t) {
    'use strict';

    let modalInstance = null;

    return {
        /**
         * Lazily creates and returns the Magento modal widget instance.
         * @returns {Object|null}
         */
        getModal: function () {
            if (modalInstance) {
                return modalInstance;
            }

            const $element = $('[data-role="garan-warranty-label-modal"]');

            if (!$element.length) {
                return null;
            }

            modalInstance = modal({
                type: 'popup',
                modalClass: 'cs-garan-warranty-label-modal-wrapper',
                title: $t('Warranty Label'),
                responsive: true,
                innerScroll: true,
                buttons: []
            }, $element);

            return modalInstance;
        },

        /**
         * Opens the shared modal, creating it first if needed.
         */
        openModal: function () {
            const instance = this.getModal();

            if (instance) {
                instance.openModal();
            }
        }
    };
});
