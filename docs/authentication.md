# User Authentication

The Authentication library that is included strives to work with known best practices for protecting your users. 
To this end, an `Auth` module has been provided that takes advantage of this for processes like user registration, 
login, logout, password resets, and more. This guide does NOT talk about the included module, since it should be easy 
to digest by looking through it. Instead, this guide goes over how configure the system and how to use the underlying 
technology so that you can intelligently modify the authentication system to meet your site's specific needs.

Do not modify the contents of any of this code directly, including views, config files, etc. Instead, you should
copy the file to the appropriate spot in your application, and modify the namespace of the file. This allows you to 
upgrade to newer versions without overwriting your own code. 

A CLI command has been provided to take care of this for you. Run the following command from the command prompt, and
it will ask you which sections you would like to "publish" into your application. 

    > php spark auth:publish

NOTE: it assumes a standard CodeIgniter 4 application structure, so will need to manually move files if you have changed 
the directory structure.

> DISCLAIMER: I am, by no means, a security expert. Any knowledge that I have has been gathered from reading articles 
from people smarter and more experienced than I am. If you know that I've explained something incorrectly and can tell 
me the correct solution, or can point to research that invalidates anything said here, please feel free to drop me a 
line and correct me. I'll make sure to read through it and try to correct either my docs or the code itself.

## LocalAuthenticator Class

The included class, `Myth\Auth\Authentication\LocalAuthenticator`, together with the `LoginModel` is the power 
behind the features listed below. If you want to create your own, create a new class that implements 
`Myth\Auth\Authentication\AuthenticatorInterface` (you can extend `AuthenticationBase` for the common parts).
Then add it to the `$authenticationLibs` array in `app/Config/Auth.php` and request it by its key:

```php
	$auth = service('authentication', 'myLibrary');
```

Without a key, the service returns the `local` library. The filters use it, and so does the
[Auth Trait](auth_trait.md) unless you [change its library](auth_trait.md#using-another-authentication-library).

### Using More Than One Library

> **Warning:** The service is shared, and there is only **one** shared instance per request: the library that was requested
> first. After that the key is ignored, without any error. For example, the filters load `local`, so a controller behind a
> filter gets `local` even if it asks for `myLibrary`.

If you use more than one library, ask for an instance that is not shared, and keep it for the rest of the request:

```php
	$auth = service('authentication', 'myLibrary', null, null, false);
```

## Logging Users In

Use the `attempt()` method to attempt to log users in. The first parameter is an array of credentials to verify the 
user against. It must hold the `password`, which will be verified against the hashed version in the database, and 
exactly one other field that identifies the user. That field must be listed in `$validFields` in `Config/Auth.php`; by 
default these are `email` and `username`. An `AuthException` is thrown for any other field, or for more than one.

```php
	$auth = service('authentication');
	
	$credentials = [
		'email'    => $this->request->getPost('email'),
		'password' => $this->request->getPost('password'),
	];
	
	$auth->attempt($credentials);
```

The method returns either `true` or `false` depending on the success/failure of the login. Users who are banned or not 
activated cannot log in. Upon an error, you can retrieve the error string by calling the `error()` method.

```php
	if (! $auth->attempt($credentials)) {
		return redirect()->back()->withInput()->with('error', $auth->error() ?? lang('Auth.badAttempt'));
	}
```

The second parameter is a boolean value that tells whether we should remember the user. See the section on 
[Remembering Users](#remembering-users) for more details. The system does allow for a user to be remembered on more than 
one device and more than one browser at a time. Which allows them to maintain separate persistent logins at home and 
work and even on their mobile device simultaneously. 

```php
	$auth->attempt($credentials, true);

	return redirect()->to('/')->withCookies();
```

A redirect is a new response, so `withCookies()` is needed to send the remember-me cookie with it.

Once a user has been successfully logged in, a `logged_in` value with the user's ID will be set in the session.

### Other Ways to Log In

| Way | When to use it |
|---|---|
| The `login` route | The ready-made login form. It does all of the above for you. |
| `$auth->attempt($credentials, $remember)` | Your own form or controller, with a password. |
| `$auth->login($user, $remember)` | You already have the `User` entity and have verified the user in some other way. |
| `$auth->loginByID($id, $remember)` | The same, when you only have the user's ID. Throws a `UserNotFoundException` if there is no such user. |

> **Warning:** `login()` and `loginByID()` do not check the password, or whether the user is banned or activated. 

## Validating Credentials

If you need to validate a user's credentials without actually logging them in, you can do so with the `validate()`. 
This is the same method used by `attempt()` to check the credentials, but it does not check whether the user is banned or 
activated. The first parameter is an array of credentials as described above.

```php
	$credentials = [
		'email'    => $this->request->getPost('email'),
		'password' => $this->request->getPost('password'),
	];
	
	if ($auth->validate($credentials)) {...}
```

By default, the method will return either true or false. However, if you want to have the user object returned to you on successful validation, you can pass in true as the second parameter.

```php
	if (! $user = $auth->validate($credentials, true)) {
		...
	}
```

## Determining If Logged In

You can use the `check()` to check if a user is logged in. As long as a user's session is valid -- it hasn't timed out, 
and they haven't logged out -- this is the only check needed to do to ensure that a user is validly logged in. If there 
is no session, `check()` also tries to log the user in with their remember-me cookie.

```php
	if (! $auth->check()) {
		session()->set('redirect_url', current_url());

		return redirect()->route('login')->withCookies();
	}
```

If the user has to reset their password, `check()` throws a `RedirectException` that sends them to the reset form. See 
[Force a password reset](#force-a-password-reset).

There are several ways to do this check:

| Where | How | Remember-me and forced reset |
|---|---|---|
| Anywhere | `service('authentication')->check()` | yes |
| Anywhere, for example in views | `logged_in()` from the [auth helper](usage.md#helper-functions) | yes |
| Routes | the [`login` filter](usage.md#restricting-by-route), which redirects guests to the login form | yes |
| Controllers | `$this->restrict()` from the [Auth Trait](auth_trait.md), which redirects guests | yes |
| View Parser templates | `{+ logged_in +}...{+ /logged_in +}` and `{+ logged_out +}...{+ /logged_out +}` | yes |
| Anywhere | `service('authentication')->isLoggedIn()` | no, it only looks at the session |

## Current User

Once logged in, the current user is stored in memory as a class variable. This can be accessed at any time with the 
`user()` method. There are no parameters. The method will return the `User` entity, or `null` if nobody is logged in.

```php
	$current_user = $auth->user();
```

`user()` and `id()` only return a user who has already been loaded in this request. Call `check()` first, unless a filter 
or the Auth Trait has already done so. The helper functions `user()` and `user_id()` call `check()` for you:

```php
	helper('auth');

	$current_user = user();
	$userId       = user_id();
```

### Current User Id
Often, you will only need the ID of the current user. You can get this with the `id()` method. It will return either 
an INT with the user's id, or NULL.

```php
	$userId = $auth->id();
```

## Logging Out
You can log a user out by calling the `logout()` method. This will destroy their current session, delete the 
remember-me cookie, and remove **all** of the user's remember-me tokens from the database. Other devices are then 
no longer remembered, but a session that is already open on another device stays valid until it ends.

There are three ways to log out:

**1. The `logout` route.** The package already provides it, so a link is enough:

```php
	<a href="<?= url_to('logout') ?>">Log out</a>
```

**2. The authentication service**, in any controller of your own:

```php
	$auth = service('authentication');

	if ($auth->isLoggedIn() || $auth->check()) {
		$auth->logout();
	}

	return redirect()->to('/')->withCookies();
```

The check before `logout()` matters: it loads the current user. Without a loaded user, `logout()` still clears the session 
and the cookie, but it cannot remove the tokens from the database and does not trigger the `logout` event. `isLoggedIn()` 
comes first, so that a user who is forced to reset their password can log out too. `withCookies()` is needed to send the 
removal of the remember-me cookie with the redirect.

**3. The [Auth Trait](auth_trait.md)**, in a controller that uses it. The trait has no logout method of its own, but it gives 
you the same service as `$this->authenticate`:

```php
	$this->setupAuthClasses();
	$this->authenticate->logout();

	return redirect()->to('/')->withCookies();
```

`setupAuthClasses()` calls `check()`, so the user is loaded. For the same reason, a user who is forced to reset their 
password is sent to the reset form instead of being logged out. Use one of the first two ways if you force password resets.

## Remembering Users
You can have a user be remembered, through the use of cookies, by passing true in as the second parameter to the 
`attempt()` method, as described above. But what happens then? I have tried to make the process as secure as possible, 
and will describe the process here so that you can understand the flow.

If you do NOT want your users to be able to use persistent logins, you can turn this off in `app/Config/Auth.php`, 
along with a number of other settings. See the section on [Configuration](#configuration), below.

If enabled, the remember-me tokens are checked automatically during the LocalAuthenticator's `check()` method. 
No further action is needed on your part. 

### Security Flow

- When a user is set to be remembered, two random values are created: a *selector* (12 bytes) and a *validator* 
  (20 bytes), both written as hexadecimal.
- The `remember` cookie on the user's machine holds `selector:validator`. Its domain, path, prefix and secure flag 
  come from `app/Config/Cookie.php`; it is always HttpOnly, so JavaScript cannot read it.
- The `auth_tokens` table stores the selector, a SHA-256 hash of the validator, and an expiry date 
  (`$rememberLength` seconds from now). The plain validator is never stored.
- When logging in automatically, the token is found by its selector, and the hash of the validator from the cookie 
  is compared with the stored hash using `hash_equals()`. An expired token is deleted and does not log anyone in.
- After each automatic login, the validator is replaced and the expiry date moves forward, so every cookie value 
  works only once.
	
## Removing All User's Persistent Logins
Logging out already removes all of the user's remember-me tokens, on every device. To do the same without logging 
the user out (for example, from an admin page), use the `LoginModel`. The only parameter is the user's ID.

```php
	model(\Myth\Auth\Models\LoginModel::class)->purgeRememberTokens($userId);
```

To remove only the expired tokens of all users, call `purgeOldRememberTokens()` on the same model. The library also does 
this by itself after some of the logins. It does nothing when `$allowRemembering` is `false`.

## Using Another User Model
The library uses `Myth\Auth\Models\UserModel`. To use a different model that extends it everywhere (login, registration, 
password reset, activation and the CLI commands), set its class name in **app/Config/Auth.php**. See
[Extending](extending.md#the-user-model).

```php
	public $userProvider = 'App\Models\UserModel';
```

To change the model of the `authentication` service only, pass it to `setUserModel()`:

```php
	$auth->setUserModel(model(\App\Models\UserModel::class));
```

## Login Attempts
Every login attempt, successful or not, is recorded in the `auth_logins` table for auditing. The library does not 
delete these records; remove old rows with your own query if you need to.

## User account activation

After the user has registered in our app, we have the option to activate the account immediately or ask for confirmation.
This is done via `$requireActivation` config variable.

Confirmation can be done in many ways. Traditionally, this is usually done by sending an email to the email address that was
used during registration. We use the `Activator` service for this.

```php
	$activator = service('activator');
	$activator->send($user);
```

By default, we provide one type of activator and this is `EmailActivator`. You can also prepare your own activator,
which will e.g. use an SMS to confirm activation. There are many possibilities.

A user can also be activated without a message:

- in code, with the `activate()` method of the User entity:

```php
	$user->activate();
	$userModel->save($user);
```

- from the command line, with [auth:activate_user](commands.md#activate-user);
- for everyone, by setting `$requireActivation = null`: users are then active right after they register.

## Changing a password

Set the `password` of the User entity and save it. The entity hashes the password; never store it yourself.

```php
	$user->password = $newPassword;
	$userModel->save($user);
```

This does not check the strength of the password. Check it first, either with the `strong_password` validation rule or with 
the [passwords service](usage.md#services). From the command line, use [auth:set_password](commands.md#set-password). Users 
who forgot their password can use the `forgot` route.

## Banning users

A banned user cannot log in with their password. The reason is saved in the `status_message` field.

```php
	$user->ban('Spam');
	$userModel->save($user);

	$user->unBan();
	$userModel->save($user);
```

`isBanned()` tells whether a user is banned. A ban does not end the sessions that are already open, and does not remove the 
remember-me tokens. Remove those with [`purgeRememberTokens()`](#removing-all-users-persistent-logins).

## Force a password reset

If you need to force a user to reset their password, you can use the `forcePasswordReset()` method on the User 
entity to generate the required information on the model. This will then be checked during the LocalAuthenticator's
`check()` method, which is used by the AuthTrait and all Filters. At this point, the user will not be able to 
proceed to any protected pages. You must save the changes through the UserModel before the changes will persist.

```php
$user->forcePasswordReset();
$userModel->save($user);
```

Users made with [auth:create_user](commands.md#create-user) have to reset their password as well.

The user is sent to the reset form with their reset token, which is valid for `Config\Auth::$resetTime` seconds.
Setting a password (for example with `php spark auth:set_password`) clears the token but keeps the forced reset.
When the token is missing or has expired, the user is logged out and asked to log in again: a new token is only
made right after they log in with their password, never from just a session or a remember-me cookie. Logging out
always works, even while a reset is forced. The flag is cleared when the user resets their password.

## Configuration
Many aspects of the system can be configured in the `Config/Auth.php` config file. To change them, create your own 
**app/Config/Auth.php** that extends `Myth\Auth\Config\Auth`, or let `php spark auth:publish` do it. Write the properties 
without a type (`public $silent`, not `public bool $silent`), as they are in the library. The main options are 
described here. The others are described in the comments of the config file itself:

| Option | Default | Purpose |
|---|---|---|
| `$landingRoute` | `'/'` | Where users go after they log in |
| `$reservedRoutes` | | The addresses of the package's routes; list only the ones you change |
| `$userProvider` | `'Myth\Auth\Models\UserModel'` | The user model, see [Extending](extending.md#the-user-model) |
| `$views`, `$viewLayout` | | The views; list only the ones you change, see [Extending](extending.md#views) |
| `$personalFields` | `[]` | Extra user fields that are saved at registration and may not be part of the password |
| `$maxSimilarity` | `50` | How similar (in percent) the password may be to the username; `0` turns the check off |
| `$minimumPasswordLength` | `8` | Used by `CompositionValidator` |
| `$silent` | `false` | What the filters do when access is denied, see [Restricting by Route](usage.md#restricting-by-route) |
| `$hashAlgorithm` | `PASSWORD_DEFAULT` | The algorithm for `password_hash()` |
| `$hashMemoryCost`, `$hashTimeCost`, `$hashThreads` | `2048`, `4`, `4` | Only used by the Argon2 algorithms |
| `$resetTime` | `3600` | How long a password reset token is valid, in seconds |

### auth.defaultUserGroup
Specifies the name of the group to which the user will be added during registration. By default, this variable is not set, so users will not be added to any group.

```php
    public $defaultUserGroup;
```

### auth.authenticationLibs
Lists the authentication libraries that `service('authentication', $key)` can return. The `local` library is the 
default, and is the one used by the filters and, unless changed, by the Auth Trait. Each value is a fully namespaced 
class name. 

```php
	public $authenticationLibs = [
        'local' => 'Myth\Auth\Authentication\LocalAuthenticator',
    ];
```

### auth.validFields
The names of the fields in the user table that are allowed to be used when testing credentials in the `validate()` method. 

```php
	public $validFields = [
        'email', 'username'
    ];
```

### auth.allowRegistration
This can be either true or false, and determines whether or not the system allows unregistered users to make a new
account by accessing `AuthController->register()`. NOTE: This setting is not enforced by `UserModel` so if you add
or edit controller and views you are responsible for checking this value.

### auth.requireActivation
This can be either null or string with a namespaced class name. Using a class name will force `activator` service to use this
class to send an activation message.

```php
	public $requireActivation = 'Myth\Auth\Authentication\Activators\EmailActivator';
```

### auth.userActivators
This is a list of available activators, along with their optional configuration variables. Class names listed here can be used
by `requireActivation` config variable.

```php
	public $userActivators = [
        'Myth\Auth\Authentication\Activators\EmailActivator' => [
            'fromEmail' => null,
            'fromName' => null,
        ],
    ];
```

### auth.activeResetter
This can be either null or string with a namespaced class name. Using a class name will force `resetter` service to use this
 class to send a reset message.

```php
	public $activeResetter = 'Myth\Auth\Authentication\Resetters\EmailResetter';
```

### auth.userResetters
This is a list of available resetters, along with their optional configuration variables. Class names listed here can be used
by `activeResetter` config variable.

```php
	public $userResetters = [
        'Myth\Auth\Authentication\Resetters\EmailResetter' => [
            'fromEmail' => null,
            'fromName' => null,
        ],
    ];
```

### auth.allowRemembering
This can be either true or false, and determines whether or not the system allows persistent logins (Remember Me). 
For most sites, you will likely want this turned on for your user's convenience. If your site holds extremely 
confidential information and you cannot have your site hacked for any reason, you should set this to false and not 
allow persistent connections ever.

```php
	public $allowRemembering = false;
```

### auth.rememberLength
This is the number of SECONDS that a persistent login lasts. A quick reference of common values is provided in the config 
file for your convenience. The default value is 30 days.

```php
	public $rememberLength = 30 * DAY;
```

### auth.hashCost
The BCRYPT method of encryption allows you to define the "cost", or number of iterations made, whenever a password hash 
is created. This defaults to a value of 10 which is an acceptable number. However, depending on the security needs of 
your application and the power of your server, you might want to increase the cost. This makes the hashing process 
takes longer.

Valid range is between 4 - 31.

```php
	public $hashCost = 10;
```

### auth.passwordValidators
This list holds the validators that will be run when checking that a password is valid. 
These are run one at a time in succession. 
You can easily add your own should you need to customize the validation rules, see 
[Writing your own validator](#writing-your-own-validator).

```php
    public $passwordValidators = [
        'Myth\Auth\Authentication\Passwords\CompositionValidator',
        'Myth\Auth\Authentication\Passwords\NothingPersonalValidator',
        'Myth\Auth\Authentication\Passwords\DictionaryValidator',
        // 'Myth\Auth\Authentication\Passwords\PwnedValidator',
    ];
```

The default validators that come with Myth:Auth are:

- CompositionValidator - Per the latest NIST recommendations checks password length.
- NothingPersonalValidator - Checks for variations on the user's personal info such as username and email in the password.
- DictionaryValidator - Compares the password with over 600,000 leaked passwords and common words in a dictionary included with this module. 
- PwnedValidator - Looks for the password in a list of over 500 million passwords exposed in data breaches.
    Because PwnedValidator uses a request to third-party API not everyone may be comfortable with using it. Therefore, this validator is optional and disabled by default. The decision to use it or not is up to you. More information and technical details can be found [here](https://www.troyhunt.com/ive-just-launched-pwned-passwords-version-2/#cloudflareprivacyandkanonymity).
    To use this validator simply remove the commented item in the $passwordValidators array.
    PwnedValidator is a good replacement for the DictionaryValidator and you probably don't have to use both.

#### Writing your own validator

Create a class that implements `ValidatorInterface`. Extend `BaseValidator`, which has the other methods that are needed:

```php
<?php

namespace App\Validation;

use CodeIgniter\Entity\Entity;
use Myth\Auth\Authentication\Passwords\BaseValidator;
use Myth\Auth\Authentication\Passwords\ValidatorInterface;

class DigitValidator extends BaseValidator implements ValidatorInterface
{
    public function check(string $password, ?Entity $user = null): bool
    {
        if (preg_match('/\d/', $password) === 1) {
            return true;
        }

        $this->error      = 'The password must contain a digit.';
        $this->suggestion = 'Add a number to your password.';

        return false;
    }
}
```

Then add `'App\Validation\DigitValidator'` to `$passwordValidators`.
