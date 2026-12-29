# The Auth Trait

The Auth Trait can be used on any Controller, and provides a number of convenience methods that work with both 
Authentication and Authorization.

## Protecting Controllers

Before you can protect a controller, you must first attach the `AuthTrait` to your controller.

```php
	class SomeController extends Controller 
	{
		use \Myth\Auth\AuthTrait;
	}
```

Once attached, you would call one of the `restrict...` methods, which will load up the Authorization and Authentication 
services, and attempt to log the user in if they're remembered or currently logged in. Each of them returns `true` when 
access is allowed, and throws a `RedirectException` when it is not.

You can call them in a single method, or in `initController()` to protect the whole controller. The examples below pass a 
path that is relative to your site, such as `my/login`. Do not pass a full URL, for example from `site_url()`: CodeIgniter 
would add the base URL to it a second time.

> **Tip:** To protect routes without changing the controllers, use the [filters](usage.md#restricting-by-route) instead.

### restrict()

This method simply ensures that the user is logged in. You can pass it a path to redirect to in the case they are not 
logged in. If none is provided, it will use the route named 'login'.

```php
	use CodeIgniter\HTTP\RequestInterface;
	use CodeIgniter\HTTP\ResponseInterface;
	use Psr\Log\LoggerInterface;

	class SomeController extends BaseController 
	{
		use \Myth\Auth\AuthTrait;
		
		public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
		{
			parent::initController($request, $response, $logger);

			$this->restrict('my/login');
		}
	}
```

To only get the result, without a redirect, pass `true` as the second parameter:

```php
	if (! $this->restrict(null, true)) {
		// The user is not logged in.
	}
```

### restrictToGroups()

Like the restrict method, this will ensure that a user is logged in, but you can also pass one or more groups as 
the first parameter to ensure that the current user is in **at least one** of those groups. The groups parameter can be 
either a single element or an array. Each group can be either the ID or the group name; names are recommended, see 
[inGroup()](authorization.md#ingroup). The second parameter accepts the path to redirect to if they are not allowed here.

```php
	// A single group, by name
	$this->restrictToGroups('admins', 'no-access');
	
	// Multiple groups, by name
	$this->restrictToGroups(['admins', 'moderators'], 'no-access');
	
	// A single group, by ID
	$this->restrictToGroups(1, 'no-access');
```

### restrictWithPermissions()

Like the restrict method, this will ensure that a user is logged in, but you can also pass one or more permissions as 
the first parameter to ensure that the current user has **at least one** of those permissions, either directly or through one 
of their groups. The permissions parameter can be either a single element or an array. Each permission can be either the ID 
or the permission name. The second parameter accepts the path to redirect to if they are not allowed here.

```php
	// A single permission, by ID
	$this->restrictWithPermissions(1, 'no-access');
	
	// A single permission, by name
	$this->restrictWithPermissions('blog.posts.view', 'no-access');
	
	// Multiple permissions, by name
	$this->restrictWithPermissions(['blog.posts.view', 'blog.posts.manage'], 'no-access');
```

> **Note:** The `permission` filter is stricter: it requires **all** of the listed permissions. To require all of them here, 
call `restrictWithPermissions()` once for each permission.

### When access is denied

- If you do not pass a path to `restrictToGroups()` or `restrictWithPermissions()`, the user is sent to the `login` route. 
  A user who is already logged in is redirected from there again, so it is better to pass a path of your own.
- Both methods add the current address to the redirect as `?request_uri=...`. The library itself does not use this value.
- An `error` flash message is only set if your controller has a method named `setMessage()`.

## Accessing the Libraries

There may be times when you don't need to hit one of the restrict* methods, but you do need to get access to the 
[Authentication](authentication.md) and [Authorization](authorization.md) libraries directly. You must first call 
the `setupAuthClasses()` method, which is called automatically by the restrict* methods and loads the libraries, 
logs users, etc.

Once that method is ran, you can get direct access to the loaded instance through either `$this->authenticate` 
or `$this->authorize` class vars.

```php
	$this->setupAuthClasses();
	$userId = $this->authenticate->id();
	$good = $this->authorize->hasPermission('blog.posts.view', $userId);
```

The services have more methods than the trait. For example, this is how to log the user out:

```php
	public function logout()
	{
		$this->setupAuthClasses();
		$this->authenticate->logout();

		return redirect()->to('/')->withCookies();
	}
```

See [Logging Out](authentication.md#logging-out) for the other ways to do it. Outside of controllers, use 
`service('authentication')` and `service('authorization')`; they are the same objects.

## Using Another Authentication Library

The trait uses the `local` library. To use another one from the `$authenticationLibs` array in **Config/Auth.php**, set the 
`$authenticationLib` property before you call any of the methods above:

```php
	$this->authenticationLib = 'myLibrary';
	$this->restrict();
```

This only works when no other library was loaded earlier in the same request, for example by a filter. See
[Using More Than One Library](authentication.md#using-more-than-one-library).

Do not declare the property again in the class that uses the trait. PHP does not allow it to have a different default value 
there.
