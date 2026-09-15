// Popup shown when a "Your legal guarantee rights" trigger is clicked - the header link and,
// when enabled, the buybox notice link on the product page both share this same trigger/modal pair.
// Displays the harmonised EU legal guarantee notice image, linking out to the configured external URL.
define(['jquery', 'Magento_Ui/js/modal/modal', 'mage/translate'], function ($, modal, $t) {
    'use strict';

    return function () {
        // Both the header link and the buybox notice trigger can render their own copy of this modal (so each
        // works independently of whether the other surface is enabled) - only the first one found on the page
        // is bound, since their content is always identical (both come from the same configuration).
        var $modal = $('[data-role="garan-legal-guarantee-notice-modal"]').first();

        if (!$modal.length) {
            return;
        }

        $modal.modal({
            type: 'popup',
            modalClass: 'garan-legal-guarantee-notice-modal-wrapper',
            title: $t('Legal Guarantee'),
            responsive: true,
            innerScroll: true,
            buttons: [],
        });

        // Rebinds cleanly even if this module is initialized more than once on the same page
        // (e.g. once from the header link, once from the buybox notice trigger on the PDP).
        $('[data-role="garan-legal-guarantee-notice-trigger"]')
            .off('click.garanLegalGuaranteeNotice')
            .on('click.garanLegalGuaranteeNotice', function (event) {
                event.preventDefault();
                $modal.modal('openModal');
            });
    };
});
