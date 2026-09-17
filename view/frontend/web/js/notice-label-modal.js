// Trigger init for static-HTML triggers (topbar, PDP), bound via data-mage-init. Opens the single
// shared notice modal instance (js/model/notice-modal.js) regardless of which trigger was clicked.
define(['jquery', 'MageSuite_Garan/js/model/notice-modal'], function ($, noticeModal) {
    'use strict';

    return function (config, element) {
        $(element).on('click', function (event) {
            event.preventDefault();

            noticeModal.openModal();
        });
    };
});
