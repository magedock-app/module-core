# magedock/module-core

The base every MageDock module needs. `GET /V1/magedock/manifest` tells the app which MageDock features the store has, where they go in the app's menu, and which endpoints they use, filtered by the ACL of the admin user or integration that asks.

Part of [MageDock](https://magedock.app), the admin app for Magento 2 stores on iOS and
Android. The app works with Magento's own API; these modules add what that API is missing.

## Install

```bash
composer require magedock/module-core
bin/magento setup:upgrade
```

Or every MageDock module at once: `composer require magedock/magedock`.

Tested with Magento Open Source 2.4.9 on PHP 8.4 (PHP 8.2 to 8.4 supported). Access follows the store's ACL: give the admin role
or integration the resources under "MageDock App".

## License

[OSL-3.0](LICENSE.txt)
