# Usage

This guide shows how to work with Myth:Auth after it is [installed](installation.md).

## Routes

Routes are defined in Auth's **Config/Routes.php** file. This file is automatically located by CodeIgniter
when it is processing the routes. There are two ways to customize them:

- To change only the addresses, use the `$reservedRoutes` property in your own **app/Config/Auth.php**, for example
  `public $reservedRoutes = ['login' => 'signin'];`. Change the values, never the keys, and list only the ones you change.
- To change anything else (such as the controller), define the route in your own **app/Config/Routes.php**. Routes defined
  there take priority over the ones from the package. Keep the route names (`login`, `logout`, `register`,
  `activate-account`, `resend-activate-account`, `forgot` and `reset-password`), because the library uses them:

```php
$routes->get('login', 'AuthController::login', ['as' => 'login']);
$routes->post('login', 'AuthController::attemptLogin');
```

## Views

Basic views are provided that are based on [Bootstrap 4](https://getbootstrap.com/docs/4.6/getting-started/introduction/) for all features.

You can easily override the views used by editing **Config/Auth.php**, and changing the appropriate
values within the `$views` variable. You only need to list the views you change. These are the default values: 

    public $views = [
        'login'           => 'Myth\Auth\Views\login',
        'register'        => 'Myth\Auth\Views\register',
        'forgot'          => 'Myth\Auth\Views\forgot',
        'reset'           => 'Myth\Auth\Views\reset',
        'emailForgot'     => 'Myth\Auth\Views\emails\forgot',
        'emailActivation' => 'Myth\Auth\Views\emails\activation',
    ];

NOTE: If you're not familiar with how views can be namespaced in CodeIgniter, please refer to 
[the CodeIgniter User Guide](https://codeigniter.com/user_guide/general/modules.html) for section
on Code Module support.

## Services

The following Services are provided by the package: 

**authentication** 

Provides access to any of the authentication packages that Myth:Auth knows about. By default
it will return the "Local Authentication" library, which is the basic password-based system.
```php
    $authenticate = service('authentication');
```
    
You can specify the library to use as the first argument. It must be a key of the `$authenticationLibs` array in
**Config/Auth.php**. Myth:Auth itself only ships `local`:
```php
    $authenticate = service('authentication', 'myLibrary');
```

The service is shared: the library that is requested first is used for the whole request, also when another key is given
later. If you use more than one, see [Using More Than One Library](authentication.md#using-more-than-one-library).

**authorization**

Provides access to the "Flat" authorization library, which is a Flat RBAC (role-based access control)
as defined by NIST. It provides user-specific permissions as well as group (role) based permissions.
```php
    $authorize = service('authorization');
```

**passwords**

Provides direct access to the Password validation system. This is an expandable system that currently
supports many of [NIST's latest Digital Identity guidelines](https://pages.nist.gov/800-63-4/). The 
validator comes with a dictionary of over 620,000 common/leaked passwords that can be checked against.
A handful of variations on the user's email/username are automatically checked against. 
The second argument, the user, is required:
```php
    $passwords = service('passwords');

    if (! $passwords->check($password, $user)) {
        echo $passwords->error();
    }
```

Most of the time you should not need to access this library directly, though, as a new Validation rule
is provided that can be used with the Validation library, `strong_password`. In order to enable this, 
you must first edit **app/Config/Validation.php** and add the new ruleset to the available rule sets:
```php
    public array $ruleSets = [
        \CodeIgniter\Validation\StrictRules\Rules::class,
        \CodeIgniter\Validation\StrictRules\FormatRules::class,
        \CodeIgniter\Validation\StrictRules\FileRules::class,
        \CodeIgniter\Validation\StrictRules\CreditCardRules::class,
        \Myth\Auth\Authentication\Passwords\ValidationRules::class,
    ];
```

Now you can use `strong_password` in any set of rules for validation:
```php
    $validation->setRules([
        'username' => 'required',
        'password' => 'required|strong_password'
    ]);
```

## Helper Functions

Myth:Auth comes with its own [Helper](https://codeigniter.com/user_guide/general/helpers.html) 
that includes the following helper functions to ease access to basic features. Be sure to
load the helper before using these functions: `helper('auth');`

**Hint**: Add `'auth'` to any controller's `$helpers` property to have it loaded automatically,
or the same in **app/Controllers/BaseController.php** to have it globally available. The
auth filters all pre-load the helper so it is available on any filtered routes.

**logged_in()**

* Function: Checks to see if any user is logged in.
* Parameters: None
* Returns: `true` or `false`

**user()**

* Function: Returns the User instance for the current logged in user.
* Parameters: None
* Returns: The current User entity, or `null`

**user_id()**

* Function: Returns the User ID for the current logged in user.
* Parameters: None
* Returns: The current User's integer ID, or `null`

**in_groups()**

* Function: Ensures that the current user is in at least one of the passed in groups.
* Parameters: Group IDs or names, as either a single item or an array of items. Names are recommended,
  see [inGroup()](authorization.md#ingroup).
* Returns: `true` or `false`

**has_permission()**

* Function: Checks that the current user has the permission, either directly or through one of their groups.
* Parameters: Permission ID or name.
* Returns: `true` or `false`

The same checks can be made in other ways, such as with the services, the filters or the
[Auth Trait](auth_trait.md). They are compared in the [Authentication](authentication.md) and
[Authorization](authorization.md) docs.

## Users

Myth:Auth uses [CodeIgniter Entities](https://codeigniter.com/user_guide/models/entities.html) 
for its User object. Your application must use that class, or one that extends it. This class
provides automatic password hashing as well as utility methods for banning/un-banning, password
reset hash generation, and more. 

It also provides a UserModel that should be used as it provides methods needed during the 
password-reset flow, as well as basic validation rules. You are free to extend this class.
To make the library use your own model, set it in **app/Config/Auth.php**:
```php
    public $userProvider = 'App\Models\UserModel';
```
See [Extending](extending.md#models) for the details and for the other models.

The UserModel can automatically assign a role during user creation. Pass the group name to the 
`withGroup()` method prior to calling `insert()` or `save()` to create a new user and the user 
will be automatically added to that group.
```php
    $user = $userModel
                ->withGroup('guests')
                ->insert($data);
```

User registration already handles this for you, and looks to the Auth config file's, `$defaultUserGroup` 
setting for the name of the group to add the user to. Please, keep in mind that `$defaultUserGroup` variable is not set by default.

## Restricting by Route

If you specify each of your routes within the `app/Config/Routes.php` file, you can restrict access
to users by group/role or permission with [Controller Filters](https://codeigniter.com/user_guide/incoming/filters.html).

First, edit **app/Config/Filters.php** and add the following entries to the `aliases` property:

```php
    'login'      => \Myth\Auth\Filters\LoginFilter::class,
    'role'       => \Myth\Auth\Filters\RoleFilter::class,
    'permission' => \Myth\Auth\Filters\PermissionFilter::class,
```

**Global restrictions**

The role and permission filters require additional parameters, but `LoginFilter` can be used to
restrict portions of a site (or the entire site) to any authenticated user. If no logged in user is detected
then the filter will redirect users to the login form.

Restrict routes based on their URI pattern by editing **app/Config/Filters.php** and adding them to the
`$filters` array, e.g.:

```php
public array $filters = [
    'login' => ['before' => ['account/*']],
];
```

Or restrict your entire site by adding the `LoginFilter` to the `$globals` array:
```php
    public array $globals = [
        'before' => [
            'honeypot',
            'login',
    ...
```

**Restricting a single route**

Any single route can be restricted by adding the `filter` option to the last parameter in any of the route definition
methods:

```php
$routes->get('admin/users', 'UserController::index', ['filter' => 'permission:manage-user']);
$routes->get('admin/users', 'UserController::index', ['filter' => 'role:admin,superadmin']);
``` 

The filter can be either `role` or `permission`, which restricts the route by either group or permission. 
You must add a comma-separated list of groups or permissions to check the logged in user against:

- `role:admin,superadmin` lets the user in if they are in **at least one** of the groups;
- `permission:manage-user,delete-user` lets the user in only if they have **all** of the permissions.

**Restricting Route Groups**

In the same way, entire groups of routes can be restricted within the `group()` method:

```php
$routes->group('admin', ['filter' => 'role:admin,superadmin'], function($routes) {
    ...
});
```

**Restricting inside a controller**

To protect a controller without touching the routes or the filters, use the [Auth Trait](auth_trait.md).

**When access is denied**

A user who is not logged in is sent to the login form. A logged-in user without the required group or
permission is handled according to the `$silent` setting in **Config/Auth.php**:

- `$silent = false` (default): a `Myth\Auth\Exceptions\PermissionException` is thrown, and CodeIgniter answers
  with **403 Forbidden**. To show your own page, create **app/Views/errors/html/error_403.php**. CodeIgniter
  also writes the exception to the log; to keep denied requests out of the log, add `403` to
  `$ignoreCodes` in **app/Config/Exceptions.php**.
- `$silent = true`: the user is redirected to the return URL saved in the session (or to `$landingRoute`)
  with the `Auth.notEnoughPrivilege` error message.

## Remember Me

"Remember Me" functionality is turned off by default though it can be turned on 
by setting the `$allowRemembering` variable to be `true` in Config/Auth.php. The remember-me cookie
uses the domain, path, prefix and secure settings from **app/Config/Cookie.php**.

## Caching

This library uses your application's cache settings to reduce database lookups. If you want
to make use of this, simply make sure that you are using a cache engine other than `dummy` and 
it is properly set up. A user's groups and permissions are cached for 300 seconds. The cache is cleared for you when
the user's groups or personal permissions change, but not when the permissions of a group change. See
[Caching](authorization.md#caching).

## Toolbar

Myth:Auth includes a toolbar collector to make it easy for developers to work with and troubleshoot
the authentication process. To enable the collector, edit **app/Config/Toolbar.php** and add it to
the list of active collectors:

```php
	public array $collectors = [
		\CodeIgniter\Debug\Toolbar\Collectors\Timers::class,
		\CodeIgniter\Debug\Toolbar\Collectors\Database::class,
        ...
		\Myth\Auth\Collectors\Auth::class,
	];
```
