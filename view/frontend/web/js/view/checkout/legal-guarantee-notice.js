// Renders the "Your legal guarantee rights" link under the Place Order button, visible only on the
// payment step, opening a popup with the harmonised EU legal guarantee notice, mirroring the header link.
define([
    'jquery',
    'ko',
    'uiComponent',
    'Magento_Ui/js/modal/modal',
    'Magento_Checkout/js/model/step-navigator',
    'mage/translate'
], function ($, ko, Component, modal, stepNavigator, $t) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'MageSuite_Garan/checkout/legal-guarantee-notice',
        },

        initialize: function () {
            this._super();

            var config = window.checkoutConfig.garanLegalGuaranteeNotice || {};

            this.hasContent = !!(config.enabled && config.imageUrl);
            this.imageUrl = config.imageUrl;
            this.externalUrl = config.externalUrl;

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

            var $modal = $('[data-role="garan-checkout-legal-guarantee-notice-modal"]');

            $modal.modal({
                type: 'popup',
                modalClass: 'garan-legal-guarantee-notice-modal-wrapper',
                title: $t('Legal Guarantee'),
                responsive: true,
                innerScroll: true,
                buttons: [],
            });
            $modal.modal('openModal');
        },
    });
});
