# slpxxv/cosmos-customer

Klienci dla [Cosmos](https://github.com/slpxxv/cosmos): rejestracja i logowanie, reset hasła, grupy klientów, panel oraz segmenty `logged_in` i `customer_group` dla full page cache.

## Instalacja

```json
"repositories": [{ "type": "vcs", "url": "git@github.com:slpxxv/cosmos-customer.git" }]
```

```bash
composer require slpxxv/cosmos-customer
php artisan cosmos:upgrade && npm run build
```

Testy: `composer install && composer test`.
