# Security policy

## Supported versions

Security fixes are applied to the latest release line.

## Reporting

Do not open a public issue containing shop credentials, feed tokens, customer data or server paths. Contact the repository owner privately with a minimal reproduction.

## Data handling

The module reads public catalog data and product availability. It does not read or export customers, addresses, carts, orders or payment data. Feed cache files are stored in PrestaShop's cache directory rather than inside the public module directory.

Feed URLs contain a random token. Treat each URL as a read-only secret and rotate it from the module configuration if it is disclosed unexpectedly.
