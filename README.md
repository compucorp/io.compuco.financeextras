[![Tests](https://github.com/compucorp/io.compuco.financeextras/actions/workflows/tests.yml/badge.svg)](https://github.com/compucorp/io.compuco.financeextras/actions/workflows/tests.yml)

## Finance extras

This extension provides CiviCRM finance improvement.

The extension must implement get_refunded_amount API to supports refund payment.

Currently only "Stripe Extension" supports refunded amount API. So, other payment processor only shows original amount as available amount.

## Implementation details
API action name : get_refunded_amount
Parameters : payment_processor_id , trxn_id

The extension is licensed under [AGPL-3.0](LICENSE.txt).

## Requirements

* PHP 8.0 or later
* CiviCRM 5.51 or later

The automated tests run on CiviCRM 6.4.1 with PHP 8.3 (the `compucorp/php-fpm.civicrm:8.3` image) and PHPUnit 9.

## Installation (Web UI)

Learn more about installing CiviCRM extensions in the [CiviCRM Sysadmin Guide](https://docs.civicrm.org/sysadmin/en/latest/customize/extensions/).

## Installation (CLI, Zip)

Sysadmins and developers may download the `.zip` file for this extension and
install it with the command-line tool [cv](https://github.com/civicrm/cv).

```bash
cd <extension-dir>
cv dl io.compuco.financeextras@https://github.com/compucorp/io.compuco.financeextras/archive/master.zip
```

## Installation (CLI, Git)

Sysadmins and developers may clone the [Git](https://en.wikipedia.org/wiki/Git) repo for this extension and
install it with the command-line tool [cv](https://github.com/civicrm/cv).

```bash
git clone https://github.com/compucorp/io.compuco.financeextras.git
cv en financeextras
```

## Running the tests

The PHPUnit tests are headless tests that run against an installed CiviCRM site, with a separate test database set as `$GLOBALS['_CV']['TEST_DB_DSN']` in `civicrm.settings.php`. From the extension directory:

```bash
phpunit9
```

The JavaScript tests use Node's built-in test runner with jsdom, so they need Node 20 and no browser:

```bash
npm ci
npm test
```

The GitHub Actions workflows `.github/workflows/tests.yml` and `.github/workflows/js-tests.yml` run both suites on every pull request.
