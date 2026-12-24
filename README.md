# Universal Product Feeds for PrestaShop

An open-source, admin-installable PrestaShop module that publishes independent product feeds for:

- Google Merchant Center;
- Meta / Facebook Catalog and Instagram;
- KurPirkt.lv;
- Salidzini.lv;
- Ceno.lv.

The module generates standards-based feed URLs. It does not require a PrestaShop subscription, a cloud relay, an OAuth connection, or access to customer/order data.

## Why one module

All five destinations use the same catalog facts: localized product copy, canonical product and category URLs, prices, availability, variants, images, brand and identifiers. A shared generator prevents the channels from disagreeing while every destination and Google/Meta target market still has its own URL, enable switch, language, currency and channel-specific fields.

## Features

- installable ZIP for **Modules > Module Manager > Upload a module**;
- PrestaShop 1.7.8–9.x and PHP 7.2–8.5 compatible source;
- multistore-aware configuration and cache files;
- Google RSS 2.0 / Merchant Center namespace output;
- Google-compatible Meta catalog RSS with Meta inventory/category fields;
- independent Latvia, Lithuania and Estonia profiles for both Google and Meta, including localized landing-page URLs;
- exact KurPirkt `<root><item>` structure;
- exact Salidzini `<root><item>` structure and optional delivery/service fields;
- dedicated Ceno.lv `<root><item>` structure with regular/sale prices, category hierarchy and its complete published delivery field set;
- configurable Ceno.lv fallback category for products assigned only to the catalog home/root;
- variants exported as separate items with stable IDs and `item_group_id`;
- real catalog language and currency selection per channel;
- tax-inclusive regular/sale prices calculated by PrestaShop;
- manufacturer, valid GTIN, MPN/reference fallback and `identifier_exists` handling;
- category paths plus optional per-category Google taxonomy mapping;
- combination color, size and material detection across common Baltic/English/Russian group names;
- main and up to ten additional product images;
- stock/backorder handling and per-channel out-of-stock filtering;
- optional shipping price and target country for Google/Meta;
- optional UTM parameters without changing canonical storefront URLs;
- random 192-bit access token with one-click rotation;
- atomic file generation, locking, TTL cache, stale-on-error fallback, ETag and Last-Modified support;
- XML parse verification before a new cache replaces the last valid feed;
- no customer data, order data, tracking pixel, external JavaScript or remote module service.

## Installation

1. Download `universalfeeds-1.2.0.zip` from the latest release.
2. Open **Modules > Module Manager > Upload a module**.
3. Upload and install the ZIP.
4. Open **Universal Product Feeds > Configure**.
5. Select language/currency and enable only the required channels.
6. Copy the generated URL into the corresponding merchant/catalog account.

Each URL includes a long random token. The feed remains publicly fetchable by the configured sales platform, but its address is not guessable. Rotating the token immediately invalidates every previously supplied URL.

## Feed behaviour

Only active, orderable products with a positive current price are exported. Google and Meta entries without an image are skipped because their base catalog specifications require an image. KurPirkt, Salidzini and Ceno may receive products without an image when the destination permits it.

When variants are enabled, each product combination receives a stable ID such as `p42-a107`; the parent is `p42`. Prices, stock, identifiers, images and product links are calculated for the exact combination.

## Google and Meta

The feed follows Google's current [RSS 2.0 product data source format](https://support.google.com/merchants/answer/14987622) and [product data specification](https://support.google.com/merchants/answer/7052112). Google and Meta each receive separate LV, LT and EE profiles so product copy and landing pages stay in the configured market language. The original `google` and `meta` URLs remain the Latvia profiles for backward compatibility. Meta accepts scheduled catalog data feeds and Google-style product data; the Meta endpoint adds inventory and Facebook category fields while keeping the same portable RSS structure.

This module publishes catalog data only. It intentionally does not create advertising campaigns, inject Meta Pixel, send Conversions API events, or obtain Merchant Center/Meta account permissions.

## KurPirkt, Salidzini and Ceno

The generated XML follows the public merchant specifications:

- [KurPirkt merchant XML example](https://www.kurpirkt.lv/rus/veikaliem.php)
- [Salidzini merchant XML specification](https://www.salidzini.lv/shops_info.php)
- [Ceno.lv XML specification](https://ceno.lv/pages/xml-file)

Prices must match the landing page. Configure delivery costs only when the same terms are visible and genuinely available to customers.

### Check two Salidzini variants before sharing a feed

Run the validator on the [two-colour sample](tests/fixtures/salidzini-variants.xml) first. It uses fictional products and example URLs. Expect two items and `"valid": true`. Then run the same check on a private copy of your own export.

```bash
php tests/validate-feed.php salidzini tests/fixtures/salidzini-variants.xml
```

Try copying the black cable's link over the white cable's link in a local copy. The validator should report a duplicate identifier for item 2. Restore the link and copy only the EAN instead. The basic check will still pass because it uses the link as the identifier for this channel.

Check these details against your shop before enabling imports:

- Open each link. It should select the right colour at the exported price. A combination without a valid identifier can inherit the parent GTIN, so check the barcode on each variant.
- Check backorders. With zero physical stock and orders allowed, the generator exports `<in_stock>1</in_stock>`. Confirm how the recipient displays that item and its delivery time.
- Check currency and delivery separately. In the example the black cable costs EUR 9.90 plus EUR 2.50 for delivery, for a total of EUR 12.40. The XML price has no currency suffix.

For example, the [PriceInfo.lv merchant form](https://priceinfo.lv/merchants/connect) offers **Salidzini tipa XML** as a field mapping. If you use it, confirm currency, VAT treatment and the two variant matches in a small test import. Keep token-bearing feed URLs out of public issues.

## Category mapping

Enter one PrestaShop category ID and Google taxonomy value per line:

```text
# Vehicle care
12=888
27=Vehicles & Parts > Vehicle Parts & Accessories
```

For products inside nested categories, the deepest mapped parent wins. A channel-level fallback category can be configured separately for Google and Meta.

## Build and validation

PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File .\build.ps1
```

Linux/macOS:

```bash
./build.sh
```

Validate an exported feed:

```bash
php tests/validate-feed.php google path/to/google-products.xml
php tests/validate-feed.php google_lt path/to/google-lithuania-products.xml
php tests/validate-feed.php salidzini path/to/salidzini-products.xml
php tests/validate-feed.php ceno path/to/ceno-products.xml
```

## Security

See [SECURITY.md](SECURITY.md). Never commit merchant credentials or replace the generated token with a short value.

## License

MIT. See [LICENSE](LICENSE).
