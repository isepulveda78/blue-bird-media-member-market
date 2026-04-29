# Blue Bird Media Member Market Testing

## Test suites

### 1) Fast unit tests (no WordPress bootstrap)
- Config: `phpunit.xml.dist`
- Command:

```bash
cd /Applications/MAMP/htdocs/bluebird/wp-content/plugins/blue-bird-media-member-market
./vendor/bin/phpunit -c phpunit.xml.dist
```

### 2) WordPress integration tests (boots real `wp-load.php`)
- Config: `phpunit.integration.xml.dist`
- Bootstrap: `tests/bootstrap.integration.php`
- Command:

```bash
cd /Applications/MAMP/htdocs/bluebird/wp-content/plugins/blue-bird-media-member-market
/Applications/MAMP/bin/php/php8.3.30/bin/php ./vendor/bin/phpunit -c phpunit.integration.xml.dist
```

## Integration test prerequisites

- MAMP MySQL must be running.
- `/Applications/MAMP/htdocs/bluebird/wp-config.php` must point to a reachable DB.
- The WordPress install must be loadable from CLI (`wp-load.php`).

If you see `Error establishing a database connection`, use the MAMP PHP binary shown above (not system PHP) and confirm MAMP MySQL is running.

## Safety notes

- Integration tests create temporary users/posts and clean them up in `tearDown()`.
- Run against a local/staging database, not production.
