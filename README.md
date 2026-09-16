# Garan

Garan resolves and displays the warranty information EU Directive 2024/825 ("Green Deal") requires: wherever a
product carrying a commercial guarantee longer than two years is offered for sale, a label communicating that
guarantee must be shown to the consumer. The module gives store administrators a rule-based mechanism to attach a
warranty label type to products, renders it consistently on the product page, cart and order confirmation email,
and lets individual products override its image, duration or text. Independently of that, it also provides a
site-wide "Legal Guarantee Notice" (the statutory two-year EU guarantee, not a specific product's label) shown in
the header, product page, checkout and order confirmation email.

## Installation

This module is optional.

Both of its features - the per-product warranty label and the Legal Guarantee Notice - are disabled by default
after installation and must be turned on explicitly in the admin configuration.

```
composer require "creativestyle/magesuite-garan" ^1.0.0
```

## User guide

This document covers developer documentation. For the user guide refer to the corresponding Confluence space
(link to be added once published).

## Admin settings

### Base settings

`Stores -> Configuration -> MageSuite -> Warranty Labels (Green Deal)`

#### General

| Name | Values | Note |
| --- | --- | --- |
| Enabled | Yes/No | Master switch for the **per-product warranty label** only (product page block, cart, order confirmation email, PDP icon/headline). Does not affect the Legal Guarantee Notice, which has its own switch below. Disabled by default. |

#### Voluntary Label

Governs the artwork and copy used when a resolved label has no per-product image override.

| Name | Values | Note |
| --- | --- | --- |
| Label Template (SVG) | file upload | The popup artwork shown for a resolved label when the product has no image override. SVG only - the upload is rejected unless it is valid SVG, and it is always sanitized (`enshrined/svg-sanitize`) before being stored, regardless of what the file claims to be. Not bundled with the module; must be provided by an administrator. |
| Identifier Attribute | product attribute code | Product attribute whose value fills the "Model identifier" field on the rendered label artwork. Defaults to `sku`. |
| Brand/Trademark Attribute | product attribute code | Product attribute whose value fills the "Brand/Trademark" field on the rendered label artwork. Works with text or select attributes. Defaults to `manufacturer`. |
| External URL | text | Destination opened when the label popup is clicked, e.g. the EU "commercial guarantee durability" page. |
| Show on Product Page | Yes/No | Shows the warranty label block on the PDP. Controls only that block - it does not affect whether the cart/email surfaces below can still link to the label artwork. |
| Show in Cart | Yes/No | Shows the warranty label under each matching item on the cart page. |
| Show in Order Confirmation Email | Yes/No | Shows the warranty label under each matching item in order confirmation emails. |

#### Legal Guarantee Notice

A separate, non-personalized feature: a static "your legal guarantee rights" notice, independent of whether any
product has a warranty label assigned.

| Name | Values | Note |
| --- | --- | --- |
| Enabled | Yes/No | Master switch for the whole feature; when off, none of the surfaces below show regardless of their own settings. Independent of "General > Enabled" above. Disabled by default. |
| Notice Image | file/image upload | Official harmonised EU legal guarantee notice artwork. Not bundled with the module; must be provided by an administrator. Raster formats are supported here; any SVG content uploaded under any extension is still sanitized before being stored. |
| External URL | text | Destination opened when the notice image is clicked, e.g. the EU guarantees page. |
| Show in Top Bar Header | Yes/No | Shows a "Your legal guarantee rights" link in the site header top bar. |
| Show in Checkout | Yes/No | Shows the same link in checkout, in the order summary sidebar. |
| Show in Order Confirmation Email | Yes/No | Shows the notice in order confirmation emails. |
| Show in Product Description | Yes/No | Shows the notice image in its own collapsible section near the product description. |
| Show in Buybox | Yes/No | Shows a clickable link, styled like the warranty label, in the product page buybox - shown independently of whether the product has a warranty label. |
| Buybox Link Text | text | Clickable text shown in the buybox, e.g. "Your Warranty Rights". |

#### PDP Design

Cosmetic settings for the per-product warranty label block only (not the Legal Guarantee Notice).

| Name | Values | Note |
| --- | --- | --- |
| Icon | file upload | Icon shown next to the warranty label on the product page. If empty, only the label text is shown. |
| Headline | text | Small headline shown above the label title on the product page (e.g. "Warranty"). If empty, no headline is shown. Defaults to "Warranty". |

### Product settings

Garan has no field for directly assigning a label type to a product - that assignment always comes from a
**Rule** (see Backend below); to target one specific product, scope a rule's conditions to match only that
product's SKU. What products *do* carry directly is a set of optional, store-view-scoped overrides layered on top
of whatever the rules resolve, added to the standard product edit form under their own "Garan" attribute group:

| Attribute | Admin label | Input | Note |
| --- | --- | --- | --- |
| `garan_image_override` | Label Image Override | image uploader | Overrides the resolved label's artwork for this product. Upload an image (jpg/jpeg/gif/png/svg - SVG content is sanitized regardless of the file's claimed extension) or enter a full URL to use an externally hosted image instead. Clearing the field and saving removes the override. |
| `garan_duration_years_override` | Duration Years Override | number | Overrides the resolved label's guarantee duration, in years, for this product. |
| `garan_title_override` | Label Text Override | text | Overrides the resolved label's displayed text for this product. |

All three are store-view scoped, so they can differ per store view, and none of them do anything unless a rule
already resolves *some* label type for the product - they override an existing resolution, they do not create one.

## Backend

Resolution happens in two stages: a background indexer pre-computes which label type (if any) applies to each
product/store pair, and a lightweight resolver reads that index at request time and layers any per-product
overrides on top.

1. **Rule matching (indexer)** - the `garan_product_label` indexer (`Model\Indexer\ProductLabel`, with `Full` and
   `Rows` actions, subscribed via `mview` to product entity and category-membership changes) evaluates every
   active `MageSuite\Garan\Api\Data\RuleInterface` record for a store, in ascending sort order, using Magento's
   native rule/condition engine (`Magento\Rule\Model\AbstractModel`, the same mechanism catalog price rules use -
   see `Model\Rule\Condition\Combine`), so rules can match on any product or category attribute. The first rule
   whose conditions validate against the product wins; the result (`label_type_id`, `rule_id`) is stored per
   product/store in `garan_product_label_index` (with a `_replica` table used during full reindex). If no rule
   matches, the product has no warranty label.

2. **Resolution at request time** - `Api\WarrantyLabelResolverInterface::resolve(int $productId, ?int $storeId)` /
   `resolveForProduct()`, implemented by `Model\WarrantyLabelResolver`, reads the indexed `label_type_id`, builds a
   `WarrantyLabelInterface` DTO (code, title, duration, image URL, external URL) from the Label Type's
   store-scoped content, and then applies the product's `garan_image_override` /
   `garan_duration_years_override` / `garan_title_override` attributes on top, if the product has them loaded.
   Results are memoized in-request only, keyed by product ID and store ID, in a plain array on the resolver
   instance - **not** in the framework cache (Redis or otherwise). This is deliberate: a warranty label is looked
   up once or twice per request at most, so a Redis round trip would cost more than it saves.
   This is the **only supported read entry point** - other modules and project customisations must resolve
   warranty labels through it rather than reading the rule/label-type tables directly, since it already applies
   both stages above.

3. **Rendering** - templates read the resolved label through `ViewModel\WarrantyLabel`. When the label has no
   per-product image override, its popup artwork is the admin-uploaded voluntary-label SVG template
   (`Model\VoluntaryLabel\SvgTemplateReader` / `SvgRenderer`), with the "Model identifier" and "Brand/Trademark"
   placeholders in the SVG replaced by the resolved product's own attribute values and the Inter font embedded
   as base64 (`FontEmbedder`, reading from the module's own shipped font files) so the label renders identically
   regardless of fonts installed on the visitor's device. `Controller\Product\Label`
   (`garan/product/label/id/<productId>`) serves that rendered SVG directly when there is no override, or issues
   a 302 redirect to the override's own URL when there is one; the same endpoint backs the product page popup,
   the cart link and the order confirmation email link, gated only by "General > Enabled" (not by
   "Show on Product Page", which governs the PDP block specifically). Its response is tagged
   (`X-Magento-Tags: cat_p_<productId>`) and publicly cacheable, invalidated by the same product-save and
   `garan_product_label` reindex events that already purge other product-scoped Varnish content - it is not left
   permanently uncacheable.

4. **Order snapshot** - when a quote item converts to an order item at checkout (`Plugin\...\SnapshotWarrantyLabel`
   on `Magento\Quote\Model\Quote\Item\ToOrderItem`), the resolved label (including any product-level overrides
   already applied) is JSON-serialized onto the order item's own `garan_warranty_label` column
   (`Model\WarrantyLabel\OrderItemSnapshot` / `DataMapper`). Historical orders and resent confirmation emails
   therefore keep showing the label exactly as it was at purchase time, unaffected by later rule, label type or
   product changes.

Admin-managed entities:

- **Label Types** (`garan/labeltype`) - code, duration (years), active flag, sort order, and store-scoped
  title/URL content (a default `store_id = 0` row plus optional per-store overrides). A Label Type carries no
  artwork of its own - a resolved label's image is either the shared voluntary-label SVG template or a
  per-product override, never something configured on the Label Type itself.
- **Rules** (`garan/rule`) - name, target Label Type, store assignment, active flag, sort order, and the embedded
  condition-tree fieldset (the standard Magento rule conditions UI).

Extension points:

- `Api\WarrantyLabelResolverInterface` - the single supported way to read a resolved label; swappable via
  `preference` if the whole resolution pipeline needs replacing.
- `Api\LabelTypeRepositoryInterface` / `Api\RuleRepositoryInterface` - standard CRUD repositories for the two
  admin-managed entities.
- `Model\Svg\Sanitizer` - if a project adds another artwork upload surface, sanitize any accepted content through
  this service rather than persisting an upload unsanitized; see the security note below.

**Security note on uploads:** all three artwork upload paths (the voluntary-label template, the Legal Guarantee
Notice image, and the per-product image override) detect SVG content by sniffing the actual file bytes, not by
trusting the filename extension, so SVG markup uploaded under a raster-looking filename cannot bypass
sanitization. The voluntary-label template field additionally rejects any upload that is not valid SVG outright,
and the popup rendering path re-sanitizes the stored template on every read as defense in depth for artwork
stored before this hardening existed.

## Frontend

Garan renders on the following surfaces:

- Header top bar link (Legal Guarantee Notice only).
- Product page: warranty label block, Legal Guarantee Notice buybox link, and a collapsible product description
  section.
- Cart page: per-item warranty label.
- Checkout page: Legal Guarantee Notice link in the order summary sidebar.
- Order confirmation email: per-item warranty label and the Legal Guarantee Notice.

### Header link

A `top.bar.legal-guarantee-notice` container is injected into `top.bar.container.wrapper` via
`view/frontend/layout/default.xml`, rendering `header/legal-guarantee-notice-link.phtml` through
`ViewModel\LegalGuaranteeNotice`. It renders nothing whenever the Legal Guarantee Notice is disabled, its
top-bar surface is disabled, or no notice image is configured.

### Product page

`view/frontend/layout/catalog_product_view.xml` adds, in order:

- `product/warranty-label.phtml` (`ViewModel\WarrantyLabel`) - the resolved label's icon/headline/title/link. If
  the label has a popup (a per-product image override or the voluntary-label SVG), clicking it opens
  `voluntary-label-modal.js`'s modal instead of navigating away.
- `product/legal-guarantee-notice-buybox.phtml` (`ViewModel\WarrantyLabel`) - the buybox link described above,
  opening its own popup via `legal-guarantee-notice-modal.js`; independent of whether the product has a warranty
  label at all.
- `product/notice-label.phtml`, added to the product details/description tabs as a collapsible section titled
  "Your Warranty Rights" (`ViewModel\LegalGuaranteeNotice`), gated by "Show in Product Description".

### Cart page

`view/frontend/layout/checkout_cart_index.xml` adds `checkout/cart/item/warranty-label.phtml`
(`ViewModel\WarrantyLabel`) to every cart item renderer type (default, simple, virtual, configurable, bundle,
downloadable, grouped, gift card), so the label shows regardless of the item's product type.

### Checkout page

`view/frontend/layout/checkout_index_index.xml` injects a `garan-legal-guarantee-notice` knockout component
(`view/frontend/web/js/view/checkout/legal-guarantee-notice.js`) into the checkout summary sidebar.

### Order confirmation email

- `view/frontend/layout/sales_email_order_items.xml` adds `email/order/item/warranty-label.phtml`
  (`ViewModel\WarrantyLabel`) as an additional child of the shared order-item renderer block.
- `view/frontend/layout/garan_email_legal_guarantee_notice.xml` (rendered via `Block\Email\LegalGuaranteeNotice`)
  adds `email/legal-guarantee-notice.phtml` (`ViewModel\LegalGuaranteeNotice`).

All user-facing strings are plain `__()` translations in the `.phtml` templates and PHP classes, translatable via
the standard CSV files: `i18n/en_US.csv`, `i18n/de_DE.csv`, `i18n/fr_FR.csv`, `i18n/it_IT.csv`.

## Styling

Garan styles, fonts and scripts are provided in the theme:

- `theme-creativeshop/src/MageSuite_Garan/index.ts`
- `theme-creativeshop/src/MageSuite_Garan/layout/catalog_product_view.xml`
- `theme-creativeshop/src/MageSuite_Garan/web/css/warranty-label.scss`
- `theme-creativeshop/src/MageSuite_Garan/web/css/fonts.css`
- `theme-creativeshop/src/MageSuite_Garan/web/fonts/inter/inter-v20-latin.woff2`
- `theme-creativeshop/src/MageSuite_Garan/web/fonts/inter/inter-v20-latin-ext.woff2`
