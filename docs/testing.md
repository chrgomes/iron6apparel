# Testing

## Automated tests

Run these on a **test site only**. They create products, orders, customers and refunds. `reset.php` refuses to run unless `WP_ENVIRONMENT_TYPE` is set to something other than `production`.

| File | Checks |
|---|---|
| `tests/integration.php` | Tax in all 13 provinces and territories, shipping zones, repeatable setup, stock history, low-stock email, shipping email, returns, refunds and restocking, dashboard figures against hand-worked ones, newsletter consent, privacy tools, table prefix, CSV safety, audit log |
| `tests/e2e.js` | A real browser: catalogue, filters, search, choosing options, sold-out blocking, cart, coupon, guest and member checkout, registration, password reset, order tracking, returns, admin screens, CSV downloads, access control, and layout at 320, 390, 768, 1024 and 1440 pixels |
| `tests/install.js` | Clean install from the zips using the admin buttons, the coming-soon page and its email sign-up, and analytics consent |

```
cd tests
wp eval-file integration.php

wp eval-file reset.php
MAIL=/path/to/test-mail.jsonl ADMIN_USER=... ADMIN_PASS=... node e2e.js https://test-site [screenshot-folder]

# Empty site with WooCommerce, the plugin and the theme uploaded but not active
MAIL=/path/to/test-mail.jsonl ADMIN_USER=... ADMIN_PASS=... node install.js https://empty-test-site [screenshot-folder]
```

The browser tests need Node and Playwright. They read emails that `support/mail-catcher.php` captures; copy that file to `wp-content/mu-plugins` on the test site.

## Results for theme 1.1.0 and plugin 1.0.1

On PHP 8.3, WordPress 7.1.5, WooCommerce 11.4.2 and MariaDB 10.11, in a local test environment:

| Check | Result |
|---|---|
| Integration | 81 of 81 passed |
| Browser, with the Stripe 11.3.0 and PayPal 4.2.3 extensions active | 96 of 96 passed |
| Clean install from the zips, with a different table prefix | 25 of 25 passed |
| Product import template | 2 products and 8 variations imported, no failures |
| Database backup and restore | Restored copy had identical checksums on all 60 tables |
| Analytics events | `view_item`, `add_to_cart`, `begin_checkout` and `purchase` carried the right values. A reload did not repeat the purchase. Google itself was not contacted |

## Not tested yet

These need your accounts or the real server. Do them on staging before launch.

- [ ] **Any Stripe or PayPal payment, refund or webhook.** The extensions were installed and Stripe was listed at checkout, but no payment was made. Test orders used cash on delivery
- [ ] Live Canada Post rates and labels, which are not part of this build
- [ ] GoDaddy hosting: caching, scheduled tasks, backups and speed
- [ ] Email reaching real inboxes
- [ ] Events arriving in a real GA4 property, including refunds
- [ ] Safari, Firefox and real phones. Tests used Chromium at phone sizes
- [ ] A screen reader
- [ ] Load and speed on the live server

## By hand, before each release

1. Buy a product on a phone as a guest, with a coupon.
2. Refund it, and check stock goes back.
3. Request a return and work it through to completed.
4. Check that the dashboard figures match the orders.
5. Look at the homepage, a product page and checkout on a phone and a computer.
