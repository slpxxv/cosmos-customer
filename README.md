# slpxxv/cosmos-customer

Customers for [Cosmos](https://github.com/slpxxv/cosmos): registration and sign-in, password reset, customer groups, an admin area, and the `logged_in` and `customer_group` segments for the full page cache.

## Installation

```json
"repositories": [{ "type": "vcs", "url": "https://github.com/slpxxv/cosmos-customer.git" }]
```

```bash
composer require slpxxv/cosmos-customer
php artisan cosmos:upgrade && npm run build
```

## Identity

- `customers.public_id` (UUID) is given to every customer on creation. Use it outside the application instead of the numeric id.
- `customers.email_verified_at` is set by `EmailVerification::verify()` and by a finished password reset. The storefront pages do not require it; an application that does checks `Customer::isEmailVerified()`.
- `DeleteCustomer` dispatches `CustomerDeleting` (inside the transaction) and `CustomerDeleted`. `ChangePassword` dispatches `CustomerPasswordChanged`.
- An application with its own sign-in pages turns the built-in ones off with the setting `customer/storefront/enabled` = `false`.
- An application may set `auth.providers.customers.model` in `config/auth.php` to a class that extends `CustomerRecord`.

Tests: `composer install && composer test`.

## License

[MIT](LICENSE.md).
