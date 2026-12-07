# Tests

```bash
php tests/run.php
```

No WordPress, no database and no network are needed: `bootstrap.php` replaces
the few WordPress functions the tested files call. The tests cover the plugin
logic (PayPal notification, payment journal, Activity tab, product wizard,
cart session rule, Readme tab). They do not replace a check on a real site.

To add a test, create `tests/test-something.php`, start it with
`require __DIR__ . '/bootstrap.php';` and call `check($condition, 'what is expected');`.

The same command runs on GitHub for every push and pull request
(`.github/workflows/php-lint.yml`). The folder is left out of the released zip.
