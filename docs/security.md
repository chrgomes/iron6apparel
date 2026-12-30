# Security

## Built in

- Card details go from the shopper's browser to Stripe or PayPal. The store keeps only what those extensions save, such as a transaction number.
- Every admin action checks permission (`manage_woocommerce`, or administrator for sensitive ones) and a one-time token.
- Input is cleaned, output is escaped, and database queries are prepared.
- Guests can only open a return with the order's secret key. Members only see their own orders.
- Public forms have a hidden trap field and a limit on repeated use.
- CSV downloads neutralise cells that a spreadsheet could run as formulas.
- XML-RPC is off, user names are not listed publicly, and sign-in errors do not say which part was wrong.
- Headers: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`.
- Staff actions are kept in the audit log.
- Google Analytics loads only after the visitor accepts.

## You need to set up

These belong to the hosting or a dedicated security plugin, and are not in our code.

- [ ] Two-factor sign-in for all staff ("Two Factor" or Wordfence). The Iron 6 screens show a reminder until one is active
- [ ] Limits on repeated sign-in attempts, a firewall and malware scanning (Wordfence, or the host's own)
- [ ] HTTPS forced on every page
- [ ] In `wp-config.php`: `define( 'DISALLOW_FILE_EDIT', true );` and `define( 'WP_DEBUG', false );`
- [ ] Daily backups, with one restore tested
- [ ] Automatic updates for WordPress security releases; other updates tested on staging first
- [ ] Unused plugins, themes and accounts removed
- [ ] Two-factor sign-in on GoDaddy, Stripe, PayPal, GitHub and your domain registrar

A Content Security Policy is not set, because the right one depends on the payment methods you enable. Add one on staging if your payment provider or auditor asks for it.

## Secrets

Never commit `wp-config.php`, API keys or database exports. This repository is public. Payment keys belong only in the extension settings on the server. If a key leaks, replace it at the provider first, then investigate.

## If the site is compromised

1. Put the store in "Coming soon" mode and tell the host.
2. Change the passwords for hosting, administrators and the database. Replace the payment keys and the salts in `wp-config.php`.
3. Restore a clean backup on staging, update everything, then replace the live site.
4. Ask a lawyer whether you must notify customers and the Privacy Commissioner of Canada.
