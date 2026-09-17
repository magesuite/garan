// Lazily creates and caches the single shared notice modal instance (see notice-label-modal.phtml,
// rendered once in before.body.end). Used by every trigger (topbar, PDP, checkout) so there is
// exactly one modal instance regardless of how many triggers are present on the page.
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

            const $element = $('[data-role="garan-notice-modal"]');

            if (!$element.length) {
                return null;
            }

            modalInstance = modal({
                type: 'popup',
                modalClass: 'cs-garan-notice-label-modal-wrapper',
                title: $t('Legal Guarantee'),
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
