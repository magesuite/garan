define([], function () {
    'use strict';

    return function (Details) {
        return Details.extend({
            defaults: {
                template: 'MageSuite_Garan/summary/item/details'
            },

            /**
             * $parent is a Totals\ItemConverter data object, not the quote item stored in
             * window.checkoutConfig.quoteItemData - modelToDataObject() strips extension_attributes
             * from it explicitly, so the warranty label has to be looked up by item_id instead.
             *
             * After a totals refresh over REST, TotalsItemInterface::getItemId() comes back as an
             * integer, while quoteItemData is built from a plain model toArray() whose values are
             * PDO strings - both sides are coerced to Number before comparing so a strict match
             * doesn't silently fail after that refresh.
             *
             * @param {Object} totalsItem
             * @return {Object|null}
             */
            getQuoteItemData: function (totalsItem) {
                var quoteItemData = window.checkoutConfig.quoteItemData || [],
                    itemId = Number(totalsItem['item_id']),
                    i;

                for (i = 0; i < quoteItemData.length; i++) {
                    if (Number(quoteItemData[i]['item_id']) === itemId) {
                        return quoteItemData[i];
                    }
                }

                return null;
            },

            getWarrantyLabel: function (totalsItem) {
                var quoteItem = this.getQuoteItemData(totalsItem),
                    extensionAttributes = quoteItem ? quoteItem['extension_attributes'] : null;

                if (!extensionAttributes || !extensionAttributes['warranty_label']) {
                    return null;
                }

                return extensionAttributes['warranty_label'];
            },

            hasWarrantyLabel: function (totalsItem) {
                return this.getWarrantyLabel(totalsItem) !== null;
            },

            getWarrantyLabelTitle: function (totalsItem) {
                var warrantyLabel = this.getWarrantyLabel(totalsItem);

                return warrantyLabel ? warrantyLabel.title : '';
            }
        });
    };
});
