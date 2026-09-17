define([
    'ko',
    'uiComponent',
    'Magento_Checkout/js/model/step-navigator',
    'MageSuite_Garan/js/model/notice-modal'
], function (ko, Component, stepNavigator, noticeModal) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'MageSuite_Garan/checkout/notice-label',
        },

        initialize: function () {
            this._super();

            var config = window.checkoutConfig.garanNoticeLabel || {};

            this.hasContent = !!(config.enabled && config.imageUrl);

            this.isVisible = ko.computed(function () {
                return this.hasContent && this.isPaymentStepActive();
            }, this);

            return this;
        },

        isPaymentStepActive: function () {
            return stepNavigator.steps().some(function (step) {
                return step.code === 'payment' && step.isVisible();
            });
        },

        openModal: function (data, event) {
            if (event) {
                event.preventDefault();
            }

            var $modal = noticeModal.getModal();

            if ($modal) {
                $modal.modal('openModal');
            }
        },
    });
});
