# MageSuite_Garan

Warranty-label display for EU Directive 2024/825 ("Green Deal"), covering the product detail page, cart and order
confirmation email.

## Purpose

The directive requires that, where a manufacturer offers a commercial guarantee exceeding two years on the whole of
a good, a label communicating this must be shown to the consumer wherever the product is offered for sale. This
module gives store administrators a mechanism to define warranty label types (statutory or voluntary) and attach
exactly one of them to each product, then renders that label consistently across the storefront, checkout and
post-purchase touchpoints.

## Rule-based resolution

For a given product (and store view), exactly one warranty label is ever shown. It is resolved by evaluating the
active `MageSuite_Garan::rule` records for the current store in ascending `sort_order`. Each rule carries a
condition tree built on Magento's native `Magento\Rule\Model\AbstractModel` /
`Magento\CatalogRule\Model\Rule\Condition\Combine` engine (the same mechanism used by catalog price rules), so
rules can match on any product or category attribute. The first rule whose conditions validate against the
product wins.

If no rule matches, no warranty label is shown for that product.

## Extension point

Other modules or project customisations should resolve warranty labels exclusively through
`MageSuite\Garan\Api\WarrantyLabelResolverInterface::resolve(int $productId, ?int $storeId = null): ?WarrantyLabelInterface`.
This is the single supported entry point; it already applies the rule matching above and should not be bypassed
by reading the rule tables directly.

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
- **Order confirmation email** — the shared `sales_email_order_items` item renderer template gains one additional
  child block.

## Admin

- **Label Types** (`garan/labeltype`) — code, category (statutory/voluntary), duration, active flag, sort order,
  and store-scoped title/url content (default `store_id = 0` row plus optional per-store overrides).
- **Rules** (`garan/rule`) — name, target label type, store assignment, active flag, sort order and the embedded
  legacy condition-tree fieldset.

## Warranty label artwork

Label Types do not carry their own artwork. A resolved warranty label's visual representation is either the
generated voluntary-label SVG (`garan/voluntary_label/svg_template`) or, per product, the `garan_image_override`
attribute — there is no shop-wide badge image to configure per Label Type.
