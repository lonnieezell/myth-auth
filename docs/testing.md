# Testing

**Myth:Auth** comes with a few classes to assist with testing authentication in your app.
All test classes are in the `Myth\Auth\Test` namespace and should be ignored in a
production environment.

## Fakers

Fakers are `Model` extensions pre-configured to generate random Entities to be used with
CodeIgniter's `Fabricator` class. These are very handy during testing if you want to create
an object on-the-fly:

```php
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Myth\Auth\Test\Fakers\PermissionFaker;
use Myth\Auth\Test\Fakers\UserFaker;

final class AuthTest extends CIUnitTestCase
{
	use DatabaseTestTrait;

	// Run the migrations of all namespaces, including Myth\Auth
	protected $namespace;

	public function testUserCanFoo(): void
	{
		helper('test');

		$user = fake(UserFaker::class);
		fake(PermissionFaker::class, ['name' => 'foo']);

		service('authorization')->addPermissionToUser('foo', $user->id);

		$this->assertTrue($user->can('foo'));
	}
}
```

The following Fakers are available, corresponding to library models:
* `GroupFaker`
* `PermissionFaker`
* `UserFaker`

Users made by `UserFaker` are not activated. They get a random password, unless you pass your own:
`fake(UserFaker::class, ['password' => 'secret'])`.

## AuthTestTrait

A trait you may add to your Test Case that provides some convenience methods that are
particularly useful during Feature Testing.

> Tip: Because these methods require no parameters you may add them to your Test Case's `$setUpMethods` for automated execution

**createAuthUser(bool $login = true, array $overrides = []): User**

Creates a new random, activated `User` from the `UserFaker` and any `$overrides` data provided.
If `$login` is true (default) it will log in the new user. Returns the new `User` entity, loaded with your own
[user model](extending.md#the-user-model) if you have set one.

**resetAuthServices()**

Resets the Authentication and Authorization services and clears `$_SESSION`. Particularly handy to
make sure all auth data is cleared between test calls.
