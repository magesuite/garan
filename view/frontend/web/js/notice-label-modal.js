define(['jquery', 'MageSuite_Garan/js/model/notice-modal'], function ($, noticeModal) {
    'use strict';

    $.widget('mgs.noticeLabelModal', {
        _create: function () {
            this.element.on('click', this._onTriggerClick.bind(this));
        },

        _onTriggerClick: function (event) {
            var $modal = noticeModal.getModal();

            event.preventDefault();

            if ($modal) {
                $modal.modal('openModal');
            }
        },
    });

    return $.mgs.noticeLabelModal;
});
