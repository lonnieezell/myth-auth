# User Authorization

A Flat RBAC authorization library is included. It provides a simple method to group users into one or 
more roles, create and assign permissions to the roles, and restrict users from gaining access to content they're not allowed to.

This guide describes the libraries and methods involved with group and permissions management, as well as actions to use 
with users for low-level security. While the class can easily be used on its own, you are encouraged to use the 
[Auth Trait](auth_trait.md) on your controllers to provide several Authentication and Authorization convenience methods.

## Authorization Service

You can get an instance of the authorization library using the provided Services class, which will automatically be 
detected by CodeIgniter. 

```php
    $authorize = service('authorization');
```

Once you have this service, you have full access to all of the methods described below.

## Configuration
Myth:Auth ships one authorization library, `Myth\Auth\Authorization\FlatAuthorization`, which implements a Flat RBAC 
system, and the `authorization` service always returns it. To use your own library, create a class that implements 
`Myth\Auth\Authorization\AuthorizeInterface`, and override the service in your application's 
**app/Config/Services.php**. Keep the same parameters as `Myth\Auth\Config\Services::authorization()`, because 
the package's class extends yours and `Myth\Auth\Test\AuthTestTrait` calls the service with them:

```php
	public static function authorization(
		?\CodeIgniter\Model $groupModel = null,
		?\CodeIgniter\Model $permissionModel = null,
		?\CodeIgniter\Model $userModel = null,
		bool $getShared = true
	) {
		if ($getShared) {
			return static::getSharedInstance('authorization', $groupModel, $permissionModel, $userModel);
		}

		return new \App\Authorization\MyAuthorization();
	}
```

## Ways to Check Access
The same check can be made in several places. Pick the one that fits where you are:

| Where | Group | Permission | With several values |
|---|---|---|---|
| Route or URI pattern ([filters](usage.md#restricting-by-route)) | `role:admins,moderators` | `permission:blog.view,blog.edit` | any group; **all** permissions |
| Controller ([Auth Trait](auth_trait.md)) | `$this->restrictToGroups([...])` | `$this->restrictWithPermissions([...])` | any group; **any** permission |
| Views and other code ([helper](usage.md#helper-functions)) | `in_groups([...])` | `has_permission('...')` | any group; one permission |
| Any user, by ID (this service) | `$authorize->inGroup([...], $userId)` | `$authorize->hasPermission('...', $userId)` | any group; one permission |
| A `User` entity | `$user->getRoles()` | `$user->can('...')` | see below |

The first three check the current user. The filters and the Auth Trait also stop the request when access is denied; the 
others only return the result.

`$user->can()` takes a permission name, not an ID. `$user->getRoles()` and `$user->getPermissions()` return arrays 
of `id => name`, with the names in lower case:

```php
	if (in_array('admins', $user->getRoles(), true)) {...}
```

# The Library API
The following methods describe the library API itself. These methods provide finer-grained abilities to work with 
the system than what the Trait provides, as well as the abilities to work with the groups and permissions themselves.

## Actions
These first methods are the methods that you will use the most throughout your application. They are the primary 
actions on users and  permissions handling.

### inGroup()
To check if a user belongs to a group, you would use the `inGroup()` method. The first parameter is the group(s) to check. 
The second parameter is the ID of the user in question.

The `group` parameter is very flexible. It can be either a single group or an array of groups. The group itself can be 
expressed as either the group's ID or the name of the group.

```php
	// Use a single group id
	$authorize->inGroup(12, $userId);

	// Use multiple group ids
	$authorize->inGroup([12,14], $userId);

	// Use a group name
	$authorize->inGroup('admins', $userId);

	// Use multiple group names
	$authorize->inGroup(['admin', 'moderators'], $userId);
```

When checking multiple groups it only checks if the user belongs to one of the groups, not all of them. In other words, it's an OR query, not an AND query.

> **Tip:** Use group names where you can. IDs are compared strictly, including their type, so whether an ID matches depends on 
whether your database driver returns `group_id` as an integer or as a string.

### hasPermission()
If you need to check if a user has a certain permission, either directly or through one of their groups, then you can use the 
`hasPermission()` method. The first parameter is the permission. It can be either its ID or its name. The second parameter is the userId to check 
against.

```php
	// Use a permission ID
	$authorize->hasPermission(12, $userId);

	// Use a permission name
	$authorize->hasPermission('manageUsers', $userId);
```

### addUserToGroup()
Adds a user to a group. The first parameter is the users ID. The second parameter is the group. The group can be either 
the group ID or the name of the group.

```php
	$authorize->addUserToGroup($userId, $group_id);
	$authorize->addUserToGroup($userId, 'moderators');
```

New users can also be added to a group while they are created:

- `$userModel->withGroup('guests')->insert($data)` adds the user to the group after the insert.
- `$defaultUserGroup` in `Config/Auth.php` does the same for everyone who registers through the registration form.

The group must already exist. These two ways do not trigger the [group events](events.md#authorization).

### removeUserFromGroup()
Removes a user from a single group. The first parameter is the user id. The second parameter is the group. The group can 
be either the group ID or the group's name.

```php
	$authorize->removeUserFromGroup($userId, $group_id);
	$authorize->removeUserFromGroup($userId, 'moderators');
```

To remove a user from all groups at once, use the model:

```php
	model(\Myth\Auth\Models\GroupModel::class)->removeUserFromAllGroups($userId);
```

### usersInGroup()
Lists all users in a single group. The group must already exist. The only parameter is the group you want to list, which can be its ID or name. It returns an array of users, each of them an array.

```php
	$users = $authorize->usersInGroup('moderators');
```

### groupPermissions()
Lists all permissions of a single group. The group must already exist. The only parameter is the group, which can be its 
ID or name. It returns an array in the format `permission ID => permission`.

```php
	$permissions = $authorize->groupPermissions('moderators');
```

### addPermissionToGroup()
Adds a permission to a single group. The permission must already exist. The first parameter is the permission. 
The second parameter is the group to add it to. Both of the parameters can be either the ID or the name.

```php
	$authorize->addPermissionToGroup($permission_id, $group_id);
	$authorize->addPermissionToGroup('permission name', $group_id);
	$authorize->addPermissionToGroup('permission name', 'group name');
	$authorize->addPermissionToGroup($permission_id, 'group_name');
```

### removePermissionFromGroup()
Removes a single permission from a group. Does not delete the permission. The first parameter is the permission. 
The second parameter is the group. Both of the parameters can be either the ID or the name.

```php
	$authorize->removePermissionFromGroup($permission_id, $group_id);
	$authorize->removePermissionFromGroup('permission name', $group_id);
	$authorize->removePermissionFromGroup('permission name', 'group name');
	$authorize->removePermissionFromGroup($permission_id, 'group_name');
```

### addPermissionToUser()
Adds a private permission to a single user. This is in addition to any permissions that might be granted by the user's groups.

The permission must already exist. The first parameter is the permission. The second parameter is the user's ID. 
The permission may be either the permission ID or the name assigned to it.

```php
	$authorize->addPermissionToUser($permission_id, $userId);
	$authorize->addPermissionToUser('permission name', $userId);
```

### removePermissionFromUser()
Removes a single private permission from a user. Does not delete the user. The first parameter is the permission. 
The second parameter is the user ID. The permission may be either the permission ID or the name assigned to it.

```php
	$authorize->removePermissionFromUser($permission_id, $userId);
	$authorize->removePermissionFromUser('permission name', $userId);
```

### doesUserHavePermission()
Checks a user to see if they have a permission, either a private one or one granted by their groups. The first parameter is the `userId`. The second parameter is 
the permission. The permission may be either the permission ID or the name of the permission. Returns either `true` or `false`.

The result is the same as that of `hasPermission()`; only the order of the parameters differs. You don't need to call it 
if you are using that method, or the `restrictWithPermissions()` method in the Auth Trait.

### error()
Returns the error of the last call that failed, as a string or an array of validation messages, or `null`.

```php
	if (! $authorize->createGroup('admins')) {
		$errors = $authorize->error();
	}
```

## Caching
The groups and permissions of a user are cached for 300 seconds, using your application's cache settings. The cache of a 
user is cleared when they are added to or removed from a group, and when their private permissions change.

It is **not** cleared when you add a permission to a group, remove one from it, or delete a group or a permission. Users of 
that group may keep their old permissions for up to 300 seconds. To apply the change at once, clear the cache of the 
affected users:

```php
	$authorize->removePermissionFromGroup('blog.posts.manage', 'moderators');

	foreach ($authorize->usersInGroup('moderators') as $user) {
		cache()->delete("{$user['id']}_permissions");
	}
```

## Groups
We refer to our Roles as Groups because we do not enforce the concept of a role. Groups are simply collections of 
users that have a set of permissions assigned to them. While it makes natural sense to treat them like roles, you could 
use them for any other purpose that you needed to. You could group beta testers into a `beta` group, for example.

### group()
Grabs the details about a single group. The only parameter is the group, which can be either the ID or its name. 
It returns an object straight from the database, or `null` if there is no such group.

```php
	$group = $authorize->group($group_id);
	// or
	$group = $authorize->group('moderators');

	// Returns a standard object with the `id`, `name` and `description`.
```

### groups()
Grabs the details about all groups in the system. Returns an array of group objects.

```php
	$groups = $authorize->groups();
```

### createGroup()
Creates a new group. The first parameter is the name of the group. The second (optional) parameter is the description.

Returns the ID of the newly created group, or `false` if it ran into errors. The name must be unique.
From the command line you can use [auth:create_group](commands.md#create-group).

```php
	$id = $authorize->createGroup('admins', 'Site Administrators with god-like powers.');
```

### deleteGroup()
Deletes a single group. Unlike most of the other methods, this first parameter must be the ID of the group to delete.

```php
	$authorize->deleteGroup($id);
```

### updateGroup()
Updates a single group. The first parameter is the group id. The second parameter is the name of the group. 
The third (optional) parameter is the group's description.

Returns either `true` or `false` on success/failure.

```php
	$authorize->updateGroup($id, 'modders', 'No description today.');
```

## Permissions
Permissions are simple strings that represent some permission your user might need to be restricted from, like 
`viewUsers` or `manageUsers`. To ensure you don't hit any issues with any other modules, you should consider adopting a 
pattern that helps to protect against collisions. This is easily done by using your name or initials, and the name of 
your module or library that this is for. If I were writing a blog module, I might use something like 
`myth.blog.managePosts`. Or `blog.posts.manage`.

### permission()
Returns the details about a single permission as an array straight from the database, or `null` if there is no such 
permission. The only parameter is the permission itself. It can be either the ID or the name.

```php
	$permission = $authorize->permission('blog.posts.manage');
	$permission = $authorize->permission(12);

	echo $permission['name'];
```

### permissions()
Returns an array of all of the permissions in the system, each of them an array. There are no parameters.

### createPermission()
Creates a new permission without assigning it to any group. The first parameter is the name of the permission. 
The second parameter is the description. Returns the ID of the new permission, or `false` on failure. 
The name must be unique.

```php
	$id = $authorize->createPermission('blog.posts.manage', 'Allows a user to create, edit, and delete blog posts.');
```

### deletePermission()
Deletes a single permission and removes it from all groups it is assigned to. The only parameter is the **permission id**. 
Returns `true` or `false` on success or failure.

```php
	$authorize->deletePermission(12);
```

### updatePermission()
Updates the details of a single permission. The first parameter is the ID. The second parameter is the name. The third (optional) parameter is the description. Returns `true` or `false` on success or failure.

```php
	$authorize->updatePermission(12, 'new.perm.name', 'A better description goes here.');
```
