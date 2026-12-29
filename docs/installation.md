# Installation

This guide takes you from an empty project to the first login.

## Requirements

- PHP 8.2 or newer
- CodeIgniter 4.7 or newer. If you do not have a project yet, create one:

    ```shell
    composer create-project codeigniter4/appstarter my-app
    ```

- A database that CodeIgniter supports

## Install with Composer (recommended)

We recommend the latest stable version. Run this command in the root folder of your project:

```shell
composer require myth/auth
```

If you need a specific version, use one of these commands instead:

| What you want | Command |
|---|---|
| Latest 2.x version | `composer require myth/auth:^2.0` |
| One exact version | `composer require myth/auth:2.0.0` |
| Latest development version | `composer require myth/auth:dev-develop` |

> **Warning:** The development version can change at any time. Do not use it on a live site.

## Install without Composer

1. Download the ZIP file from the [Releases](https://github.com/lonnieezell/myth-auth/releases) page.
2. Unpack it to **app/ThirdParty/myth-auth/**, so that **app/ThirdParty/myth-auth/src/** exists.
3. Add the namespace in **app/Config/Autoload.php**:

    ```php
    public $psr4 = [
        APP_NAMESPACE => APPPATH,
        'Myth\Auth'   => APPPATH . 'ThirdParty/myth-auth/src',
    ];
    ```

## Initial setup

The package is installed. Now follow these steps once, before you open the site. They are the same for both ways of
installing.

### 1. Connect the database

> **Note:** If your application already uses a database, skip this step and go to [step 2](#2-create-the-tables).

If the database is not set up yet, create an empty one. Then copy the file **env** to **.env** in the root folder of your
project and set these values, without `#` at the start of the line:

```ini
database.default.hostname = localhost
database.default.database = my_database
database.default.username = my_user
database.default.password = my_password
database.default.DBDriver = MySQLi
```

For other databases, see the CodeIgniter
[database configuration](https://codeigniter.com/user_guide/database/configuration.html).

### 2. Create the tables

```shell
php spark migrate --all
```

> **Warning:** The package needs its own table named `users`. If your database already has a table with this name, the
> migration does not change it. It then stops with an error, or it finishes but registration does not work. Use an empty
> database to try the package. Moving existing users to Myth:Auth is not covered here.
>
> Never run `php spark migrate:rollback` or `migrate:refresh` in such a database: they delete the `users` table, even if
> it is your own.

### 3. Add the password rule

In **app/Config/Validation.php**, add the last line to `$ruleSets`:

```php
public array $ruleSets = [
    Rules::class,
    FormatRules::class,
    FileRules::class,
    CreditCardRules::class,
    \Myth\Auth\Authentication\Passwords\ValidationRules::class,
];
```

Without it, registration stops with an error.

### 4. Choose how accounts are activated

By default, a new user has to click a link in an email. To try the package without a mail server, create
**app/Config/Auth.php** and turn this off:

```php
<?php

namespace Config;

class Auth extends \Myth\Auth\Config\Auth
{
    public $requireActivation = null;
}
```

The "forgot password" form still needs working email.

> **Warning:** On a live site, set up **app/Config/Email.php** and remove this line, so that users have to confirm their
> email address.

## Run the application

1. In **.env**, set the development mode, so that you can see errors:

    ```ini
    CI_ENVIRONMENT = development
    ```

    > **Warning:** On a live site, use `production`.

2. Start the server:

    ```shell
    php spark serve
    ```

3. Open <http://localhost:8080/register> and create a user. The password needs at least 8 characters and must not contain
   your username or email.
4. Open <http://localhost:8080/login> and log in. You are sent to the home page.
5. To log out, open <http://localhost:8080/logout>.

If your application runs at another address, use that address instead of `http://localhost:8080`, and set the same one as
`app.baseURL` in **.env**.

## Protect a page

So far, every page is still open to everyone. To let only logged-in users see a page:

1. In **app/Config/Filters.php**, add the last line to `$aliases`:

    ```php
    public array $aliases = [
        // ...
        'login' => \Myth\Auth\Filters\LoginFilter::class,
    ];
    ```

2. In **app/Config/Routes.php**, add the filter to a route:

    ```php
    $routes->get('dashboard', 'Home::index', ['filter' => 'login']);
    ```

3. Log out and open <http://localhost:8080/dashboard>. You are sent to the login form, and back to the page after you log
   in.

To allow only some groups of users, see [Restricting by Route](usage.md#restricting-by-route).

## Common problems

| What you see | What to do |
|---|---|
| `"strong_password" is not a valid rule` | Add the password rule, see [step 3](#3-add-the-password-rule) |
| Table `users` doesn't exist | Create the tables, see [step 2](#2-create-the-tables) |
| `Can't create table ... auth_tokens`, or `Unknown column` in the table `users` | Your database has its own `users` table. To try the package, use an empty database. Do not rename or delete your table: your application still needs it |
| "This user account is not yet activated" | Open the link in the email, or run `php spark auth:activate_user user@example.com` |
| "Failed to send activation message to: ..." | Check **app/Config/Email.php**. The user is already created, so do not register again: activate the account with the command above |
| `"login" filter must have a matching alias defined` | Add the alias in **app/Config/Filters.php** |
| `Type of Config\Auth::$... must not be defined` or `must be omitted` | Remove the type from the property: `public $requireActivation`, not `public ?string $requireActivation` |
| Page not found at `/register` | Run `php spark routes`. If `register` is not in the list, the package is not found: check the installation |

## Next steps

- [Restrict pages by group or permission](usage.md#restricting-by-route)
- [Create groups and users](commands.md) from the command line
- [Change the settings](authentication.md#configuration), such as the password rules
- [Use your own views, model or user fields](extending.md)
- Before you go live: set up email, turn account activation back on, and set `CI_ENVIRONMENT = production`

## Updating and removing

| What you want | Command |
|---|---|
| See the installed version | `composer show myth/auth` |
| Update | `composer update myth/auth` |
| Go back from the development version to stable | `composer require myth/auth:^2.0` |
| Remove | `composer remove myth/auth` |

Before you update to a new major version, read [Changes and upgrading](_changes.md). After an update, run
`php spark migrate --all` to apply new migrations, if there are any.

Before you remove the package, undo your changes that use it: the rule set in **app/Config/Validation.php**, the filters,
and your own **app/Config/Auth.php**. Otherwise the application stops with an error. The database tables are not removed.

If you installed without Composer, replace the folder **app/ThirdParty/myth-auth/** with the new version to update.
