# slpxxv/cosmos-customer

Customers for [Cosmos](https://github.com/slpxxv/cosmos): registration and sign-in, password reset, customer groups, an admin area, and the `logged_in` and `customer_group` segments for the full page cache.

## Installation

```json
"repositories": [{ "type": "vcs", "url": "git@github.com:slpxxv/cosmos-customer.git" }]
```

```bash
composer require slpxxv/cosmos-customer
php artisan cosmos:upgrade && npm run build
```

Tests: `composer install && composer test`.
