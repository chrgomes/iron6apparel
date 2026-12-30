# Administrator guide

For running the store day to day. The **Iron 6** menu has the management screens; products and orders are in the normal WooCommerce menus.

## Each day

1. **Iron 6 > Dashboard**: sales, orders to ship, low stock and return requests.
2. **WooCommerce > Orders**, filter by Processing: these are paid and need packing.
3. **Iron 6 > Returns**: answer new requests.

## Orders

| Status | Meaning |
|---|---|
| Pending payment | Not paid. Stock is held for 60 minutes, then the order is cancelled |
| On hold | Waiting for you to confirm payment |
| Processing | Paid. Pack it |
| Completed | Shipped and finished. The return window starts here |
| Cancelled, Refunded, Failed | Closed |

**To ship an order:** open it, add a fulfilment, choose the items, enter the carrier and tracking number, and tick the box to notify the customer. When everything has shipped, set the order to Completed. An order can go in several shipments.

**To refund:** open the order and press Refund, enter quantities, and leave "Restock refunded items" ticked if the goods can be sold again. Choose the button that names Stripe or PayPal so the money really goes back. "Refund manually" only records it.

## Products

**One product by hand**

1. Products > Add New. Enter the name, description, photos, and both the collection (such as Men) and the category (such as Training Shirts).
2. Set Product data to **Variable product** and give it a SKU such as `I6-M-TEE-010`.
3. On Attributes, add Colour and Size, choose the values, and tick "Used for variations".
4. On Variations, generate all variations. For each, set the price, stock and photo. Leave the SKU empty and it is filled in when you save.
5. On Shipping, enter the weight and dimensions.

**Many products**

1. Copy [product-import-template.csv](product-import-template.csv) and replace the example rows. Keep one `variable` row per product, followed by one `variation` row for each colour and size.
2. In the Images column, put web addresses of the photos, separated by commas.
3. Products > Import. New products arrive as drafts so you can check them.

New colours need a swatch: Products > Attributes > Colour > Configure terms, then set the colour and its SKU code.

**Where products appear**

- New Arrivals: newest first
- Best Sellers: by units sold
- Sale: anything with a sale price
- Homepage: the newest products, then the best sellers once there are sales. The three collection tiles use the photos set in Appearance > Customize > Homepage

## Stock

**Iron 6 > Inventory** lists every SKU, with sold-out and low items first.

- To record a delivery, damage or a count, use **Adjust stock**: SKU, Add / Remove / Set to, quantity and reason.
- **Movement history** shows each change, who made it, and the order behind it.
- Sales, cancellations and restocked refunds are recorded automatically.
- An email goes out when an item reaches its low-stock level (5 unless you set another).

Locations are labels for your records. The store sells from one combined quantity per SKU.

## Returns

1. The customer asks from their account, or from Order Tracking if they were a guest. Only completed orders inside the return window qualify.
2. Open the request and approve or reject it. Write the message the customer should get, such as the return address.
3. When the parcel arrives, mark it received.
4. Refund the order as above, or create a new order for an exchange. Then mark the return completed.

The customer is emailed at each step. Marking a return completed does not move money or stock; the refund does.

## Discounts

Marketing > Coupons. You can set a percentage or amount, an expiry date, a minimum spend, a usage limit, and the products or categories it covers.

## Reports

**Iron 6 > Reports** covers sales by period, collection, category and product, and downloads as CSV.

| Figure | What it counts |
|---|---|
| Gross sales | Before discounts and refunds, without tax and shipping |
| Net sales | After discounts and refunds, without tax and shipping |
| Refunds | Money returned, **including** its tax and shipping |

New orders can take a few minutes to show. Tax and coupon reports are in WooCommerce > Analytics. Use the tax report for filing, and check it with your accountant.

## Customers and newsletter

- **Iron 6 > Customers**: orders and spending for each customer.
- **Iron 6 > Newsletter**: people who confirmed by email. Download the CSV into your email service, and only email those marked as subscribed. The CSV includes a personal unsubscribe link for each person. Put it in your mailings, or use your email service's own link and treat its list as the main one.
- Before launch, the coming-soon page collects sign-ups too. They are listed with the source `coming-soon`.
- For a request to see or delete someone's data, use Tools > Export Personal Data or Erase Personal Data. Returns and newsletter records are included.

## Changing the site

- Homepage photos and wording: Appearance > Customize > Homepage
- Other pages: Pages
- Menus: Appearance > Menus
- Social links, return window and analytics: Iron 6 > Settings and setup
- Shipping prices: WooCommerce > Settings > Shipping

Pressing **Set up the store** again is safe for pages, menus and zones you have changed, but it resets the WooCommerce settings it manages, and removes tax rates you leave unticked.

## Staff access

Give order staff the **Shop manager** role. Keep Administrator for one or two people. Never share accounts, because **Iron 6 > Audit log** records actions by user.

## When something goes wrong

| Problem | Try |
|---|---|
| Reports are behind, or filters miss new products | WooCommerce > Status > Scheduled Actions: look for overdue or failed tasks |
| Emails do not arrive | Send a test from your SMTP plugin and check its log |
| A payment failed | WooCommerce > Status > Logs, then the stripe or ppcp log. Also check the provider's dashboard |
| Changes do not show | Clear the hosting cache and refresh |
| Something broke after an update | Restore on staging, or upload the previous theme or plugin zip |
