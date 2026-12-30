# Iron 6 Apparel store

WordPress and WooCommerce store for Iron 6 Apparel. This repository holds only our own code: a theme (how the store looks) and a plugin (business functions WooCommerce does not have). WordPress, WooCommerce and the payment extensions are installed on the host, not stored here.

| Path | What it is |
|---|---|
| `wp-content/themes/iron6` | Theme |
| `wp-content/plugins/iron6-core` | Plugin: stock history, returns, dashboard and reports, newsletter, analytics, SEO, security, store setup |
| `theme-src` | Bootstrap Sass and JavaScript the theme is built from |
| `bin/build.sh` | Builds the two installable zip files into `dist/` |
| `tests` | Automated tests |
| `tools` | Script that draws the sample garment pictures |
| `brand` | Official logos |
| `docs` | Guides, listed below |

## Guides

- [Deployment on GoDaddy](docs/deployment-godaddy.md), including the launch checklist
- [Administrator guide](docs/administrator-guide.md), for running the store day to day
- [Database architecture](docs/database-architecture.md)
- [Security](docs/security.md)
- [Testing](docs/testing.md), including what has not been tested yet
- [Product import template](docs/product-import-template.csv)

## Requirements

PHP 8.1 or later, WordPress 6.8 or later, WooCommerce 10.2 or later. Tested on PHP 8.3, WordPress 7.1.5, WooCommerce 11.4.2 and MariaDB 10.11.

## Changing the code

```
bin/build.sh                  # compile assets, check PHP syntax, write dist/iron6.zip and dist/iron6-core.zip
cd theme-src && npm run css   # styles only
cd theme-src && npm run js    # script only
```

Compiled assets are committed, so the host never needs Node. When you release a change, raise `Version` in the theme's `style.css` and `I6T_VERSION` in its `functions.php`, or `Version` and `I6_VERSION` in `iron6-core.php`, so browsers fetch the new files.

## Logo

Both official logos are in `brand`:

- `iron6-logo-primary.png`: the supplied artwork, unmodified. The website uses this one, from `wp-content/themes/iron6/assets/images/iron6-logo.png`.
- `iron6-logo-horizontal.png`: the approved side-by-side version for wide spaces, made from the same artwork. It is enlarged from a 1024-pixel original, so have it redrawn as a vector file before printing.

Use either one whole. Do not crop, recolour, redraw or split them.
