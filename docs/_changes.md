# Highlighted Changes in Version 

## 2.0.0

Released December 29, 2026

Version 2.0 brings Myth:Auth up to date with CodeIgniter 4.7 and PHP 8.2+, and fixes several bugs that were
found while testing it on a live site. To upgrade an existing application, follow
[Upgrading from 1.x to 2.0](#upgrading-from-1x-to-20) below.

Requirements:

- PHP 8.2 or newer (tested on PHP 8.2, 8.3, 8.4 and 8.5)
- CodeIgniter 4.7 or newer. Composer will not install 2.0 together with an older CodeIgniter; use 1.x there.

Changed behavior:

- The remember-me cookie takes its domain, path, prefix and secure settings from `Config\Cookie`.
  They used to come from `Config\App`, which no longer has them.
- `ValidatorInterface::check()` (custom password validators) uses `CodeIgniter\Entity\Entity` for the
  `$user` parameter. The old `CodeIgniter\Entity` class no longer exists in CodeIgniter.
- Group and permission names must be unique. The `is_unique` rules in the models used a wrong placeholder,
  so duplicate names were accepted before.
- When a logged-in user lacks the required group or permission, the `role` and `permission` filters now
  answer with **403 Forbidden** instead of 500. `PermissionException` implements
  `CodeIgniter\Exceptions\HTTPExceptionInterface` with code 403.
- Forced password reset: a new reset code is only made right after the user logs in with their password.
  If the code is missing or expired, a user known only by the session or the remember-me cookie is logged
  out and has to log in again. Logging out always works, even while a reset is forced.
- After logging in, users are no longer sent back to one of the library's own pages (login, register,
  forgot, reset, activation). They go to `$landingRoute` instead. A page saved by the `login` filter, or
  any other previous page, is still used.
- The names of the library's routes no longer change when you change their addresses in `$reservedRoutes`. The name is
  always the key, for example `login`; it used to be the same as the address. The `$reservedRoutes` property of
  `BaseFilter`, the parent of the filters, holds these names.

Enhancements:

- Added `Config\Auth::$userProvider`: the name of the user model that the library uses, see
  [Extending](extending.md#models). `auth:publish` sets it when you publish both the models and the config file.
- `$views` and `$reservedRoutes` in your own **app/Config/Auth.php** only need the keys you change. The others keep
  their default values.
- Added `PermissionException::forNotEnoughPrivilege()`
- Added `LoginModel::deleteRememberToken()`
- Added the `Auth.resetTokenInvalid` language string (English and Russian; other languages show the
  English text until they are translated)
- Updated the development tools: PHPUnit 11, PHPStan 2, Psalm 6, Rector 2, CodeIgniter DevKit 1.3.
  The tests run on PHP 8.2, 8.3, 8.4 and 8.5.

Bugs Fixed:

- Some settings in the application's own **app/Config/Auth.php** were ignored on CodeIgniter 4.4 and newer, without any
  error. This affected the password rules (`$minimumPasswordLength`, `$maxSimilarity`, `$personalFields`,
  `$passwordValidators`), your own classes in `$requireActivation` and `$activeResetter`, the options in
  `$userActivators` and `$userResetters`, the views of the emails, `$reservedRoutes`, and `$landingRoute` in the filters.
- The expiry date of remember-me tokens is now checked. Expired tokens are removed.
- Changes to the remember-me cookie are now sent with redirects: the cookie is removed after logout and
  when a filter finds an expired token, and a remembered user who opens the login page keeps the renewed cookie.
- On PHP 8.4 the password was re-hashed on every login. `Password::needsRehash()` now compares with the
  `Config\Auth` hash settings.
- The migration's `down()` method failed when a `DBPrefix` was set.
- The migration silently skipped a `users` table of another application, and a later `php spark migrate:rollback` deleted
  that table. The migration now stops with an error, before it creates anything, when the table does not have the fields
  that the library needs.
- A used or invalid password reset link said "Unable to locate a user with that email". It now says that
  the reset code is invalid or has already been used.
- A user created with `auth:create_user` and given a password with `auth:set_password` was stuck on the
  reset form and could not log out.

### Upgrading from 1.x to 2.0

There are no database changes, so no new migration needs to be run.

1. Make sure the application runs on PHP 8.2+ and CodeIgniter 4.7+, then update the package:
    ```shell
    > composer require myth/auth:^2.0
    ```
2. If you have your own **app/Config/Auth.php**, read through it: **all of its settings now apply**. Settings that were
   ignored on CodeIgniter 4.4 and newer (see above) start to work, also when they are weaker than the defaults. For
   example, a `$minimumPasswordLength` below 8 allows shorter passwords, and other values in `$reservedRoutes` change the
   addresses of the login and registration pages.
3. If you have your own user model, set its class name in **app/Config/Auth.php**. Without this the library uses its own
   model:
    ```php
    public $userProvider = 'App\Models\UserModel';
    ```
4. Check **app/Config/Cookie.php**: its `domain`, `path`, `prefix` and `secure` settings now apply to the
   remember-me cookie.
5. If you wrote your own password validators, change the signature of `check()` to
   `check(string $password, ?\CodeIgniter\Entity\Entity $user = null): bool`.
6. Look for duplicate group and permission names. Until they are unique, saving one of these records will
   fail validation:
    ```sql
    SELECT name, COUNT(*) FROM auth_groups GROUP BY name HAVING COUNT(*) > 1;
    SELECT name, COUNT(*) FROM auth_permissions GROUP BY name HAVING COUNT(*) > 1;
    ```
7. If you copied files into your application with `php spark auth:publish` (controller, filters, models,
   views, config), those copies do not get the fixes above. Compare them with the new versions, in
   particular `AuthController` and the filters. If you use your own user model, also replace
   `model(UserModel::class)` with `model($this->config->userProvider)` in your copy of `AuthController` (five places).
8. If you changed addresses in `$reservedRoutes`, use the route names in `route_to()`, `url_to()` and
   `redirect()->route()`: `route_to('login')`, not `route_to('signin')`. If your own filter extends `BaseFilter`, the
   values of `$this->reservedRoutes` are these names, not addresses.
9. Denied access now answers with 403. If you catch `PermissionException` or rely on the status code, check
   that code. Optionally, add **app/Views/errors/html/error_403.php** for your own page, and add `403` to
   `$ignoreCodes` in **app/Config/Exceptions.php** to keep denied requests out of the log.
10. If your application overrides the `Auth` language file, you may add the new `resetTokenInvalid` string.

## 1.2.0

Released July 13, 2022

Enhancements:

- Added alternate authorization Models with stronger typing

## 1.1.0

Released July 13, 2022

Enhancements:

- Updated development tools to the CodeIgniter DevKit
- Added Config\Auth::$landingRoute variable to set landing page (route name) after user success to login
- Added Config\Auth::$reservedRoutes variable to set named routes
- Added a check for custom validation rules during registration via `$registrationRules` property in **app/Config/Validation.php**
- Reworked all filters, added BaseFilter. Login, permission and role filters now extends BaseFilter
- Added new php spark auth:list_users command to list all registered users
- Added validation rules for email in attemptForgot() method of AuthController
- Updated language and doc files to reflect latest changes

Bugs Fixed:

- Fixed a bug in Auth trait's restrictWithPermissions() method preventing to check multiple permissions at once
- Fixed a namespace error in published views with auth:publish command
- Fixed issue with forcePasswordReset() method of user entity preventing PostgreSQL support
- Fixed a bug with views when your project folder is not root folder
- Fixed improper redirection issue to '/' when site is served from sub-directory
- Fixed argument type error in Password::verify() method
- Fixed argument type error in AuthenticationBase class login() method
- Fixed type error in LocalAuthenticator when result from user model is not instance of User entity
- Fixed a bug in login filter causing redirect loop

These are just highlights. Visit the [CHANGELOG](https://github.com/lonnieezell/myth-auth/blob/develop/CHANGELOG.md) for more details.

## 1.0.1

Released July 2, 2021

Enhancements:

- Added Infection for mutation testing (test quality testing)
- Added RoaveBC to detect breaking changes
- Added Tachycardia for slow test detection and annotation
- Added Coveralls to track and record test coverage
- Switched code style enforcement to PHP CS Fixer to match the framework (awaiting configuration)
- Added `FlatAuthorization::usersInGroup()`

Bugs Fixed:

- Fixed a typo causing user activation to fail
- Enforced user field validation to prevent false password validation failures
- Fixed a bug preventing empty cache stores

## 1.0 final

Released June 9, 2021

Breaking Changes:
- Config\Auth::$requireActivation should now be `null` instead of `false`
- Config\Auth::$activeResetter should now be `null` instead of `false`
- `UserModel` now requires `username` to be 30 characters or less (to match the database restriction)

Enhancements:

- All password-related features have been moved to a new class, `Myth\Auth\Password`, and can be accessed statically.
- New Slovak translation
- New German translation
- New Indonesian translation
- New Dutch translation
- New CLI command: auth:activate_user
- New CLI command: auth:hash_password
- New CLI command: auth:set_password
- new Fakers for Groups, Permissions, and Users for use during testing
- AuthController now has a `_render` method you can override if you use a different view renderer, like Twig
- new method: `GroupModel::getGroupsForUser`

Bugs Fixed:

- fixed improper redirect issue where it was using base_url instead of site_url
- permissions cache is now deleted when the groups cached is deleted
- Login filter now ignores the activate account link


## 1.0-beta 3  

Released May 11, 2020

Security Fixes:

The biggest fix this time around was by michalsn that restricts the fields passed during registration
to only those defined in Config\Auth::$validFields and $personalFields, as well as password. This stops
someone from passing in `active=1` in your form and bypassing activation. If you cannot update Myth:Auth
due to core CodeIgniter version requirements, then please adjust your published AuthController as
shown in the `attemptRegister()` method of the
[AuthController](https://github.com/lonnieezell/myth-auth/blob/develop/src/Controllers/AuthController.php) (see `$allowedPostFields`).

Enhancements:

- User entity now has `getRoles()` method
- can re-send activation emails manually now.
- Filters have been added to the list of items that can be published
- new Russian translation
- new Brazilian Portuguese translation
- new Italian translation
- adjusted username validation to include some punctuation

Bugs Fixed: 

- Can no longer create multiple groups of the same name.
- Fixed an issue with remember-me cookies not being sent with redirects (requires latest develop branch of CI4)

These are just highlights. See the full changelog for more details. 

