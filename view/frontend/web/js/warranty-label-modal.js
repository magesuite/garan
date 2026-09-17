// Trigger init for the PDP warranty label link, bound via data-mage-init. Opens the shared warranty
// label modal instance (js/model/warranty-modal.js).
define(['jquery', 'MageSuite_Garan/js/model/warranty-modal'], function ($, warrantyModal) {
    'use strict';

    return function (config, element) {
        $(element).on('click', function (event) {
            event.preventDefault();

            warrantyModal.openModal();
        });
    };
});
