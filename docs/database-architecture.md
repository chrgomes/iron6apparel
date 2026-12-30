# Database architecture

WooCommerce is the source of truth for products, stock, orders, customers, coupons and tax. Iron 6 Core adds five tables for things WooCommerce does not record. It never copies WooCommerce data into a second place that could disagree.

Every table name uses the site's own prefix (`$wpdb->prefix`), shown here as `{prefix}`. Nothing assumes `wp_`.

## Where store data lives

| Data | Storage |
|---|---|
| Products and variations | `{prefix}posts`, `{prefix}postmeta`; fast lookups in `{prefix}wc_product_meta_lookup` |
| Colour, size and category | `{prefix}terms`, `{prefix}term_taxonomy`; filter lookups in `{prefix}wc_product_attributes_lookup` |
| Orders | High-Performance Order Storage: `{prefix}wc_orders`, `{prefix}wc_order_addresses`, `{prefix}wc_order_operational_data`, `{prefix}wc_orders_meta` |
| Order lines | `{prefix}woocommerce_order_items`, `{prefix}woocommerce_order_itemmeta` |
| Customers | `{prefix}users`, `{prefix}usermeta`, `{prefix}wc_customer_lookup` |
| Report figures | `{prefix}wc_order_stats`, `{prefix}wc_order_product_lookup` |
| Tax rates, shipping zones | `{prefix}woocommerce_tax_rates`, `{prefix}woocommerce_shipping_zones` and related |
| Shipments and tracking | WooCommerce Fulfillments tables |
| Card numbers | Not stored. They go from the shopper's browser to Stripe or PayPal |

Code reads and writes products and orders through WooCommerce's own classes (`wc_get_order`, `WC_Product`, `wc_update_product_stock`). The only direct reads of WooCommerce tables are stock lists and totals, which use the product lookup table for speed.

## Iron 6 tables

Times are UTC. Links to WooCommerce records are by ID. As in WordPress itself, there are no foreign key constraints, so history survives when a product or order is deleted.

### `{prefix}i6_stock_movements`

One row for each stock change, whatever caused it. Rows are never edited.

| Column | Meaning |
|---|---|
| `product_id`, `sku` | Variation or simple product. The SKU is copied so history still reads correctly if it later changes |
| `qty_before`, `qty_change`, `qty_after` | Quantities |
| `reason` | Such as sale, cancellation, refund, stock received, damaged or count |
| `order_id` | Related order, or 0 |
| `location_id` | Related `i6_warehouse_locations.id`, or 0 |
| `note`, `user_id`, `created_at` | Who, when and why |

Indexes: `(product_id, id)`, `created_at`, `order_id`.

### `{prefix}i6_warehouse_locations`

`id`, `code` (unique), `name`, `is_active`. Locations label stock movements. WooCommerce still holds one sellable quantity per SKU, so this is not stock by warehouse.

### `{prefix}i6_returns`

| Column | Meaning |
|---|---|
| `order_id`, `customer_id` | Order, and the account if there is one (0 for guests) |
| `status` | `requested`, `approved`, `received`, `completed` or `rejected` |
| `resolution` | Refund or exchange |
| `items` | JSON list of order line IDs and quantities |
| `reason`, `customer_note`, `admin_note`, `tracking_number` | Details |
| `created_at`, `updated_at` | Times |

Indexes: `order_id`, `status`. The refund itself is a normal WooCommerce refund on the order.

### `{prefix}i6_audit_logs`

`user_id`, `action`, `object_type`, `object_id`, `summary`, `created_at`. Entries older than the period set in Iron 6 > Settings and setup (365 days by default) are removed daily.

### `{prefix}i6_subscribers`

`email` (unique), `status`, `source`, `consent_text` (the exact wording agreed to), `token`, `consented_at`, `unsubscribed_at`, `created_at`. The wording and time are kept as evidence of consent under Canada's anti-spam law.

## Relationships

```
wc_orders 1 ---- * order items ---- 1 product variation
    |                                      |
    +---- * i6_returns                     +---- * i6_stock_movements * ---- 0..1 i6_warehouse_locations
    +---- * i6_stock_movements
users 1 ---- * i6_returns, i6_audit_logs, i6_stock_movements
```

## SKU format

`I6-{M|W|A}-{type}-{number}-{colour}-{size}`, for example `I6-M-TEE-001-BLK-M`. M is men, W women, A accessories. When a parent product has a SKU in this format, saving a variation with an empty SKU fills it in.

## Upgrades and removal

The table definitions are in `includes/class-i6-install.php`, with a version number in the `i6_db_version` option. After an update with a new number, WordPress's `dbDelta` adds what is missing without dropping data.

Deactivating the plugin keeps everything. Deleting it also keeps the tables, unless "Also delete stock history, returns, subscribers and the audit log" is ticked in its settings.
