# MageSuite_Garan

## Overview

- Module: `MageSuite_Garan`
- Namespace: `MageSuite\Garan`
- Package: `creativestyle/magesuite-garan`
- GitLab repo: `magesuite/garan`
- Project: reusable MageSuite module (MGS-5794; also delivered for a client project as CAP-171)
- Depends on:
  - `Magento_Rule`, `Magento_CatalogRule`: rule model and product conditions (`Model/Rule/Condition/*` extend the catalog rule conditions)
  - `Magento_Catalog`, `Magento_Eav`: product attributes, product repository plugins, category index tables
  - `Magento_Quote`, `Magento_Sales`, `Magento_Checkout`: order item snapshot, cart renderers, checkout config provider
  - `Magento_Bundle`, `Magento_Downloadable`, `Magento_GroupedProduct`: their cart item renderers get the label block
  - `Magento_Widget`, `Magento_Ui`, `Magento_Backend`, `Magento_MediaStorage`, `Magento_Config`, `Magento_PageCache`, `Magento_Cms`: used but not all in `module.xml` sequence (see Known inaccuracies)
  - `enshrined/svg-sanitize`: sanitising every uploaded or rendered SVG
  - theme-creativeshop: SCSS (`src/MageSuite_Garan/`), moves `garan.product.label` to `product.info.main.section.form`, and its `order_new*.html` email templates include the `garan_email_notice_label` handle
- Admin config: MageSuite tab, section `garan` (groups `general`, `warranty_label`, `notice_label`, `pdp_design`)
- Admin menu: Catalog > Inventory > Warranty Labels (`garan/labeltype/index`, `garan/rule/index`)
- ACL: `MageSuite_Garan::garan` with `::label_type`, `::rule`; config `MageSuite_Garan::config`; product image upload uses `Magento_Catalog::products`
- Config reader: `Helper/Configuration.php`

## Summary

Shows the EU Directive 2024/825 (Green Deal) warranty information in the storefront: a per-product voluntary warranty label (commercial guarantee) on the product page, cart and order confirmation email, and the harmonised legal guarantee notice in the top bar, product buybox/description, checkout payment step, order email and a CMS widget. Label types (code, duration in years, per-store title and URL) are assigned to products by admin warranty rules with catalog-rule-style conditions, resolved through the `garan_product_label` indexer. Products can override image, duration and title, and hide the notice; the label popup is either the uploaded image override or an SVG generated from an admin-uploaded template filled with duration, model identifier and brand. Order items keep a JSON snapshot of the label as it was at purchase time.

## Features

### 1. Label types and warranty rules (MGS-5794)

- Why: label to show must be manageable per SKU and by rules (brand/category/attribute), translated per store view
- Entry: admin controllers `Controller/Adminhtml/LabelType/*`, `Controller/Adminhtml/Rule/*` (route `garan`), UI components `garan_label_type_*`, `garan_rule_*`; repositories `Api/LabelTypeRepositoryInterface`, `Api/RuleRepositoryInterface` (no `webapi.xml`, PHP API only)
- DB: `garan_label_type` (code unique, `duration_years`, `is_active`, `sort_order`), `garan_label_type_store` (title, url per store; `image` column disabled), `garan_rule` (`label_type_id`, `conditions_serialized`, `sort_order`), `garan_rule_store`
- Logic:
  - rules are ordered by `sort_order` ASC; the first matching active rule wins
  - rules and label types assigned to store 0 apply to every store (`addStoreFilter()` always adds store 0)
  - label content per store falls back to store 0 (`ResourceModel/LabelType::getContentForStore()`); empty title falls back to the code
  - relative label URLs get the store base URL, `www.` URLs get `https://`
- Gotchas:
  - rule conditions use own classes `Model/Rule/Condition/Combine` and `Product` (type stored in `conditions_serialized`); renaming them breaks saved rules
  - the rule store multiselect reuses `Magento\Cms\Ui\Component\Listing\Column\Cms\Options`
  - store 0 content of a label type is never deleted when it is removed from the dynamic rows
  - `Delete` actions for both entities are GET (`HttpGetActionInterface`)

### 2. Product label indexer (MGS-5794)

- Entry: `etc/indexer.xml` + `etc/mview.xml`, `Model/Indexer/ProductLabel.php`, actions `Model/Indexer/ProductLabel/Action/Full.php` and `Rows.php`
- DB: `garan_product_label_index` (product_id, store_id → label_type_id, rule_id), `garan_product_label_index_replica` for the full reindex (`ActiveTableSwitcher`)
- Logic:
  - full reindex fills the replica per store in pages of 500 products, then swaps tables; registers product cache tags
  - mview subscribes to all product EAV tables, `catalog_product_entity` and `catalog_category_product`
  - product save (plugin `InvalidateWarrantyLabelCacheOnSave` on `Magento\Catalog\Model\ResourceModel\Product::save`, global) clears the resolver cache and reindexes the row unless the indexer is "Update by Schedule"
  - rule / label type save and delete (events `magesuite_garan_rule_*_after`, `magesuite_garan_label_type_*_after`) go through `Model/Indexer/InvalidateProductLabelIndex`: reindex all, or only invalidate when scheduled or inside a DB transaction
- Gotchas:
  - model `*_save_after` / `*_delete_after` events fire inside the resource model transaction, so admin saves in practice only invalidate the index; labels change after the `indexer_reindex_all_invalid` cron or a manual reindex
  - a rule change does not show until the index is rebuilt; storefront reads only the index, never evaluates rules
  - `Plugin/.../ProductCategoryList/UseCategoryMembershipCache` is a global `around` plugin on `Magento\Catalog\Model\ProductCategoryList::getCategoryIds()`; it answers from `CategoryMembershipCache` (shared instance, filled by the indexer per batch from `catalog_category_product` + `catalog_category_product_index_store*`) for preloaded products, so in the same process other callers get that snapshot
  - `ProductLabelIndex` writes with `insertOnDuplicate()`

### 3. Warranty label resolution and product overrides (MGS-5794)

- Entry: `Model/WarrantyLabelResolver.php` (`Api/WarrantyLabelResolverInterface`), `Model/WarrantyLabel/ProductOverridesApplier.php`, `GeneratedLabelFilter.php`
- Config: `garan/general/is_enabled` (no default, i.e. off), `garan/warranty_label/disable_label_generator` default `0`
- DB: product attributes (group `Garan`, store scope) `garan_image_override` (varchar), `garan_duration_years_override` (int), `garan_title_override` (varchar); all in `catalog_attributes.xml` `quote_item`
- Logic:
  - index → label type (must be active) → store content → product overrides (image, duration, title)
  - with the generator disabled, labels without an image override resolve to `null` everywhere (PDP, cart, email, snapshot read)
  - plugin `AddWarrantyLabelExtensionAttribute` (global, `afterGet`/`afterGetById` on `ProductRepositoryInterface`) sets the `warranty_label` product extension attribute when the module is enabled
- Gotchas:
  - the extension attribute plugin runs on every repository product load (one index query per product + label type load)
  - the resolver memoises per product/store in a shared instance; `forgetProduct()` is called on product save

### 4. Label image: override upload and SVG generator (MGS-5794)

- Entry: `Controller/Product/Label.php` (frontend `garan/product/label/id/<productId>`, GET), `Model/Product/GetProductLabelImage.php`, `Model/WarrantyLabel/SvgRenderer.php`, `SvgTemplateReader.php`, `FontEmbedder.php`; admin upload `Controller/Adminhtml/Product/UploadImageOverride.php` + form modifier `Ui/DataProvider/Product/Form/Modifier/ImageOverride.php` (`etc/adminhtml/di.xml`)
- Config: `garan/warranty_label/svg_template` (SVG only, `media/garan/warranty_label/`), `identifier_attribute` default `sku`, `brand_attribute` default `manufacturer`, `external_url` (EU guarantee page)
- Logic:
  - override set: controller redirects to the override URL; otherwise it returns the generated SVG (`image/svg+xml`), tagged `cat_p_<id>`, public, FPC TTL
  - generator replaces `<tspan x="0" y="0">XX</tspan>` (duration; x=65 for one digit), the text `Model identifier`, and the `<text transform="translate(6.32 74.52)">` node (brand), then inlines the Inter woff2 fonts as base64 (cached under `garan_warranty_label_font_face_css`)
  - uploads (override, SVG template, notice image, PDP icon) pass through `Model/Svg/Sanitizer.php`; templates are sanitised again on every render
  - override files land in `media/garan/product_override/` as `garan-image-override.<ext>`; the attribute holds the file name or a full external URL
- Gotchas:
  - the SVG placeholders are tied to the official EU artwork layout; another template needs these exact strings or the fields stay unfilled
  - the admin `imageUploader` posts nothing when cleared, so `ClearImageOverrideWhenNotSubmitted` (adminhtml `afterInitialize` on the product initialization helper) sets the attribute to null when the key is missing; `FlattenImageOverrideOnSave` (global `beforeSave` on the product resource, sortOrder 5) turns the uploader array into a file name, so an external URL can only be set via import/API
  - external override URLs are never fetched for dimensions (no outbound request during render)
  - `Label` controller loads any product ID through the repository, without status/visibility/website check

### 5. Storefront display of the warranty label (MGS-5794)

- Entry: layouts `catalog_product_view.xml` (`garan.product.label` with children `warranty`/`notice` in `product.info.form.content`, modal in `before.body.end`), `checkout_cart_index.xml` (block in every cart item renderer incl. `giftcard`), `sales_email_order_items.xml`; view model `ViewModel/WarrantyLabel.php`
- Config: `garan/warranty_label/show_on_product_page`, `show_in_cart`, `show_in_email` (default `1`); `garan/pdp_design/icon` (`media/garan/`), `headline` default `Warranty`
- Logic:
  - PDP: headline/icon shell renders only when the warranty or the notice child has output; warranty link opens the modal with the override image or inline SVG
  - cart and email link to `garan/product/label` instead of embedding the image
  - PDP and cart templates pass the product they already hold (registry product, cart item product with the `quote_item` override attributes) to `getProductWarrantyLabel()` -> `resolveForProduct()`; only the email fallback without a snapshot resolves by ID, which loads the product through the repository
- Gotchas:
  - `sales_email_order_items.xml` replaces the template of core block `additional.product.info`; another module setting that template conflicts
  - the email shows the snapshot title, but its link renders the product's current label
  - order view in the customer account is not handled by this module

### 6. Order item snapshot (MGS-5794)

- Entry: plugin `SnapshotWarrantyLabel` (global, `afterConvert` on `Magento\Quote\Model\Quote\Item\ToOrderItem`, sortOrder 10), `Model/WarrantyLabel/OrderItemSnapshot.php`
- DB: `sales_order_item.garan_warranty_label` (JSON: code, durationYears, title, imageUrl, url)
- Logic:
  - written at order placement when the module is enabled for the quote store
  - email reads the snapshot first and falls back to the live resolver for older orders

### 7. Legal guarantee notice (MGS-5794)

- Entry: `ViewModel/NoticeLabel.php`; top bar block in `default.xml` (`top.bar.container.wrapper`, theme-creativeshop container), shared modal `garan.notice-label.modal` in `before.body.end` on every page; PDP buybox `product/label/notice.phtml` and description tab `product/notice-label.phtml`; checkout component `js/view/checkout/notice-label` in the sidebar summary + `Model/Checkout/ConfigProvider.php` (`etc/frontend/di.xml`, key `garanNoticeLabel`); email handle `garan_email_notice_label` (`Block/Email/NoticeLabel.php`, needs `order_id`)
- Config: `garan/notice_label/is_enabled` (no default, i.e. off; independent of `general/is_enabled`), `image` (`media/garan/notice_label/`), `external_url`, `show_in_top_bar` `1`, `show_in_checkout` `1`, `show_in_email` `1`, `show_in_description` `0`, `show_in_buybox` `1`, `buybox_link_text` `Your Warranty Rights`
- Logic:
  - nothing renders without an uploaded notice image (artwork not bundled)
  - all triggers open the single modal via `js/model/notice-modal.js`; the checkout link shows only on the payment step
- Gotchas:
  - the email part appears only when the email template contains `{{layout handle="garan_email_notice_label" order_id=$order_id area="frontend"}}` (theme-creativeshop `order_new.html`, `order_new_guest.html`)

### 8. Image dimensions (TOYS-1911)

- Why: reading the image on every render logged a warning for each SVG (`Unsupported image format`), because the Magento image adapter cannot read SVG
- Entry: `Model/Image/DimensionsReader.php` (skips `.svg`), `Model/NoticeLabel/ImageDimensions.php`, `Model/Image/SaveImageDimensions.php` + `Model/ResourceModel/ImageDimensions.php`; data patch `Setup/Patch/Data/SaveExistingImageDimensions.php`
- Config: `garan/notice_label/image_dimensions` (not in `system.xml`): JSON `{image, width, height}` written by code in the scope of the image
- DB: `garan_image_dimensions` (`path` relative to `pub/media` as primary key, `width`, `height`), product image overrides only
- Logic:
  - notice image: `afterSave()` of the `WarrantyLabelImage` config backend saves the dimensions in the same scope when the value changed or a file was uploaded (an upload can reuse the old file name when that file is missing); `afterDelete()` ("Use Default"), an emptied value, an SVG or an unreadable image remove them
  - the storefront uses the stored dimensions only when their `image` equals the effective notice image, so values inherited from another scope or left over after `config:set` / config import are ignored and the image renders without `width`/`height`
  - product image override: `ImageOverrideUploader::upload()` saves the dimensions to `garan_image_dimensions` under the path without a leading slash (database media storage returns `/file`)
  - storefront (`NoticeLabel::getImageDimensions()`, `ImageOverrideUrlResolver::resolveDimensions()`) reads only config or the table, never the file
  - the data patch fills both for notice images in `core_config_data` (every scope) and local product image overrides that existed before; a path that leaves the media directory is logged and skipped, so it cannot stop `setup:upgrade`
- Gotchas:
  - a file replaced on disk outside the admin upload keeps its old dimensions until it is uploaded again
  - an image set with `config:set` or a config import has no dimensions until it is uploaded in the admin

### 9. Hide notice per product (MGS-5836)

- Why: some products must not show the legal guarantee notice
- DB: product attribute `hide_notice_label` (boolean, store scope, default 0), `catalog_attributes.xml` `quote_item`
- Entry: `Model/NoticeLabel/HiddenNoticeLabelChecker.php`; plugin `SnapshotHideNoticeLabel` (global, `afterConvert` on `ToOrderItem`, sortOrder 20)
- Logic:
  - PDP buybox and description: hidden when the current product has the flag
  - checkout and order email: hidden only when every visible item has the flag
  - the order-time value is stored as `hide_notice_label` in the order item's `info_buyRequest`; emails read that, not the product

### 10. Notice link widget (CAP-171)

- Entry: `etc/widget.xml` `garan_notice_label_link`, `Block/Widget/NoticeLabel/Link.php`, templates `widget/notice-label/link_block.phtml`, `link_inline.phtml`
- Logic:
  - parameters `anchor_text` (default "Your legal guarantee rights"), `title`, template
  - renders nothing when the notice is disabled or has no image; relies on the modal from `default.xml`

## Known inaccuracies

- `etc/module.xml` sequence misses modules the code uses: `Magento_Cms` (rule form store options), `Magento_PageCache` (`Controller/Product/Label` TTL), `Magento_Widget`, `Magento_Ui`, `Magento_Backend`, `Magento_MediaStorage`, `Magento_Config`; `Magento_Cms` and `Magento_PageCache` are missing from `composer.json` too
- `etc/db_schema_whitelist.json` is out of date: lists `garan_label_type.category` and `duration_months` (schema has `duration_years`), an FK name `GARAN_LBL_TYPE_STORE_LBL_TYPE_ID_GARAN_LBL_TYPE_LBL_TYPE_ID` that differs from `db_schema.xml`, and the replica table with the main table's index names
- Commits "front refactor" cite MGS-5784, which is an unrelated Content Constructor video ticket; the work belongs to MGS-5794
- `README.md` only links a Confluence page; there is no `changelog.xml`
- Jira MGS-5794 lists the customer account (order view) as a display place; the module does not cover it

## Tests

- `Test/Integration/` with shared builders `GaranTestFixtureBuilder.php`, `OrderPlacementFixtureBuilder.php`: repositories, indexer (full, row, deactivated rule), resolver, SVG sanitizer, image dimensions (notice upload to config, SVG not inheriting default, "Use Default" fallback, data patch incl. invalid paths), order item snapshot (incl. placement through checkout), hide-notice checker and snapshot plugin, extension attribute plugin, category membership cache plugin, admin save/inline edit/render controllers, image override clear on save, `garan/product/label` controller, rendering of PDP/cart/email/top bar/widget blocks
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-garan/Test/` (run as in `mgs-cli`)
- Not covered: frontend JS (modals, checkout component), rule/label-type event invalidation path, staging (`row_id`) behaviour of the mview subscriptions
