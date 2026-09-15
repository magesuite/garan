// Popup shown when the voluntary warranty label is clicked on the product page.
// Wraps the server-rendered, per-product templated SVG artwork as the modal content.
define(['jquery', 'Magento_Ui/js/modal/modal', 'mage/translate'], function ($, modal, $t) {
    'use strict';

    return function () {
        var $modal = $('[data-role="garan-voluntary-label-modal"]');

        if (!$modal.length) {
            return;
        }

        $modal.modal({
            type: 'popup',
            modalClass: 'garan-voluntary-label-modal-wrapper',
            title: $t('Warranty Label'),
            responsive: true,
            innerScroll: true,
            buttons: [],
        });

        $('[data-role="garan-voluntary-label-trigger"]').on('click', function (event) {
            event.preventDefault();
            $modal.modal('openModal');
        });
    };
});
