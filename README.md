# MageSuite_Garan

Warranty-label display for EU Directive 2024/825 ("Green Deal"), covering the product detail page, cart, checkout
order summary / mini-cart, order confirmation email and customer order view.

## Purpose

The directive requires that, where a manufacturer offers a commercial guarantee exceeding two years on the whole of
a good, a label communicating this must be shown to the consumer wherever the product is offered for sale. This
module gives store administrators a mechanism to define warranty label types (statutory or voluntary) and attach
exactly one of them to each product, then renders that label consistently across the storefront, checkout and
post-purchase touchpoints.

## Two-tier resolution

For a given product (and store view), exactly one warranty label is ever shown. It is resolved in two steps, in
this order:

1. **Direct override** — the store-view scoped product dropdown attribute `garan_warranty_label`. If an
   administrator (or the PIM/ERP integration, via the standard Magento product attribute API) has set this
   attribute on the product, the referenced label type wins outright.
2. **Rule matching** — if no direct override is set, the active `MageSuite_Garan::rule` records for the current
   store are evaluated in ascending `sort_order`. Each rule carries a condition tree built on Magento's native
   `Magento\Rule\Model\AbstractModel` / `Magento\CatalogRule\Model\Rule\Condition\Combine` engine (the same
   mechanism used by catalog price rules), so rules can match on any product or category attribute. The first rule
   whose conditions validate against the product wins.

If neither step yields a label, no warranty label is shown for that product.

## Extension point

Other modules or project customisations should resolve warranty labels exclusively through
`MageSuite\Garan\Api\WarrantyLabelResolverInterface::resolve(int $productId, ?int $storeId = null): ?WarrantyLabelInterface`.
This is the single supported entry point; it already applies the two-tier resolution above and should not be
bypassed by reading the `garan_warranty_label` attribute or the rule tables directly.

## Caching

The resolver deliberately does **not** use the framework cache (Redis or otherwise). It only memoizes results
in-request, keyed by product ID and store ID, in a static array on the resolver instance. This is intentional:
warranty labels are looked up once or twice per request at most, and a previous project audit found several
MageSuite modules over-using Redis-backed caching for similarly cheap, low-frequency lookups. See
`etc/changelog.xml` for the recorded decision.

## Storefront touchpoints

- **Product page** — `MageSuite\Garan\ViewModel\WarrantyLabel` rendered via `product/warranty-label.phtml`.
- **Cart** — one block per item renderer type (`checkout.cart.item.warranty-label.<type>`), following the same
  hotspot pattern `magesuite-brand-management` uses for brand badges, wired through the theme's
  `Magento_Checkout::cart/item/default.phtml` hotspot.
- **Checkout order summary / mini-cart** — a `warranty_label` extension attribute added to
  `Magento\Quote\Api\Data\CartItemInterface`, populated by a plugin on
  `Magento\Quote\Api\CartItemRepositoryInterface::getList()`, and rendered by a RequireJS mixin on
  `Magento_Checkout/js/view/summary/item/details`.
- **Order confirmation email / customer order view** — the shared `sales_order_item_renderers` /
  `sales_email_order_renderers` item renderer templates gain one additional child block each.

## Admin

- **Label Types** (`garan/labeltype`) — code, category (statutory/voluntary), duration, active flag, sort order,
  and store-scoped title/image content (default `store_id = 0` row plus optional per-store overrides).
- **Rules** (`garan/rule`) — name, target label type, store assignment, active flag, sort order and the embedded
  legacy condition-tree fieldset.

## Warranty label artwork

The module does **not** bundle any official EU or national warranty-label artwork. No such assets were available
at build time, and bundling a fabricated "official" image would be factually incorrect and a potential copyright
issue. The module only provides the mechanism: an administrator uploads the correct artwork per label type (and
per store view, if needed) through `garan/labeltype/upload` from the Label Type edit screen. Seeded default label
types ship with an empty image field until an administrator provides one.
