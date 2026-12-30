# Deployment on GoDaddy

Written for GoDaddy Managed WordPress or WooCommerce hosting. GoDaddy changes its dashboard and plans, so menu names may differ, and these steps have not yet been run on a real GoDaddy account.

Build and test on a staging site first. Take payments live last.

## 1. Before you start

1. Check that the plan has PHP 8.1 or later, HTTPS, daily backups and a staging site.
2. Check GoDaddy's current list of blocked plugins. Managed hosts often block backup and caching plugins because they provide their own.
3. Have ready: the domain, a sending address such as orders@ your domain, and Stripe, PayPal and Canada Post accounts.

## 2. Install

1. Create the WordPress site. If you can choose a table prefix, use something other than `wp_`.
2. In Settings > General, set the time zone to your city. In Settings > Permalinks, choose "Post name".
3. Install and activate **WooCommerce** from Plugins > Add New. Skip its setup wizard.
4. Go to Plugins > Add New > Upload Plugin, upload `iron6-core.zip` and activate it.
   Over the command line, the first command after activating WooCommerce may do nothing and show no message. Run it again.
5. Go to Appearance > Themes > Add New > Upload Theme, upload `iron6.zip` and activate it.
6. Open **Iron 6 > Settings and setup**. Tick only the taxes you are registered to collect, then press **Set up the store**. This creates the currency, taxes, shipping zones, categories, pages and menus.
7. Optional: press **Load sample products** to see the store filled in. Remove them before launch.

With SSH, `wp iron6 setup --taxes=gst` and `wp iron6 samples` do the same.

Setup hides the whole site from visitors until you launch. You can still see it while signed in as an administrator. Visitors see a coming-soon page with an email sign-up. Before you share it, set up email (section 5), because each sign-up must be confirmed from an emailed link, and enter your address in WooCommerce > Settings > General, which the page then shows. The sign-up page needs WooCommerce 11.4 or later; older versions show WooCommerce's own page.

## 3. Payments

Card details never touch this site; the official extensions send them straight to the provider.

**Stripe:** install "WooCommerce Stripe Gateway", then go to WooCommerce > Settings > Payments > Stripe, connect your account and turn on **test mode**.

**PayPal:** install "WooCommerce PayPal Payments", open it in the same place and connect with **sandbox** turned on.

In test mode, place an order with each method, then check:

- [ ] The order becomes Processing and shows a transaction number
- [ ] The customer and shop emails arrive
- [ ] A declined test card shows an error and creates no paid order
- [ ] A bank-verification (3-D Secure) test card works
- [ ] A full and a partial refund from the order screen reach the provider
- [ ] The Stripe screen reports that webhooks are working

The numbers for test cards are in Stripe's and PayPal's own documentation.

## 4. Shipping

Setup creates flat rates with free shipping above a threshold. **These amounts are placeholders.** Change them in WooCommerce > Settings > Shipping.

| Zone | Flat rate | Free from |
|---|---|---|
| Ontario | $12 | $150 |
| Quebec | $13 | $150 |
| Western Canada | $17 | $150 |
| Atlantic Canada | $17 | $150 |
| Northern Territories | $32 | $300 |

Live Canada Post prices and label printing are not part of this build. They need a Canada Post business account and an extension:

- For live rates at checkout, WooCommerce sells an official Canada Post extension.
- For labels, use that extension if it covers them, or Canada Post's own online tools, and paste the tracking number into the order.

Add live rates inside the existing zones, and remove the flat rate once they work. UPS and FedEx can be added the same way later. Every product needs a weight and dimensions for live rates.

## 5. Email

WordPress's own mail often lands in spam. Install an SMTP plugin, connect it to a proper mail service, and add the SPF, DKIM and DMARC records the service gives you to your domain. Set the sender in WooCommerce > Settings > Emails. Then test an order, a password reset, the contact form, a newsletter sign-up and a return.

## 6. Scheduled tasks

WooCommerce uses background tasks for reports and shop filters. They run when people visit, so on a quiet site they can lag.

1. In WooCommerce > Status > Scheduled Actions, check that nothing is long overdue or failed.
2. If the host offers cron jobs, add `define( 'DISABLE_WP_CRON', true );` to `wp-config.php` and run `wp cron event run --due-now` every 5 minutes.

After importing products, the colour and size filters fill in only once these tasks have run.

## 7. Caching

Exclude the cart, checkout and my-account pages from any page cache or CDN, along with visitors who have the `woocommerce_items_in_cart` or `wp_woocommerce_session_*` cookies. Hosts with WooCommerce support usually do this already. To check, put an item in the cart in one browser and make sure a private window shows an empty cart.

Clear the cache after every theme or plugin update.

## 8. Security

Follow [security.md](security.md): two-factor sign-in, firewall and login limits, and `DISALLOW_FILE_EDIT`.

## 9. Backups

1. Turn on daily backups in the hosting dashboard, for both files and database.
2. Also export the database before each update: `wp db export backup.sql`, or phpMyAdmin.
3. **Restore one onto staging before launch**, then check that a recent order, its customer and the stock levels are right.

Do not restore an old backup over a live store without first exporting the orders placed since; they would be lost.

## 10. Launch checklist

Business content to replace or confirm:

- [ ] Sample products removed; real products, prices, photos and stock loaded
- [ ] Shipping rates and free-shipping thresholds
- [ ] Tax registrations and rates checked by an accountant
- [ ] Size guide measurements match your garments
- [ ] Return window, and the Returns, Privacy and Terms pages reviewed by a lawyer
- [ ] Store address in WooCommerce > Settings > General, and social links in Iron 6 > Settings and setup
- [ ] Homepage photos and wording in Appearance > Customize > Homepage

Technical:

- [ ] Payment, email and restore checks above all done
- [ ] "Cash on delivery" and other unused payment methods off
- [ ] GA4 measurement ID entered, if you want analytics. If you use Google's or another plugin for GA4, leave it empty so sales are not counted twice
- [ ] HTTPS on every page
- [ ] Settings > Reading: "Discourage search engines" is off
- [ ] A phone order placed from start to finish

Go live:

1. Switch Stripe and PayPal from test to live.
2. In WooCommerce > Settings > Site visibility, choose **Live**.
3. Place one small real order with each method, and refund it.
4. Submit `https://your-domain/wp-sitemap.xml` in Google Search Console.

## Updating later

1. Take a backup.
2. Update on staging and place a test order.
3. Repeat on the live site: upload the new zip and choose "Replace current with uploaded". Settings and data are kept.
4. To undo, upload the previous zip.

If the host supports deploying from Git, deploy only `wp-content/themes/iron6` and `wp-content/plugins/iron6-core`.
