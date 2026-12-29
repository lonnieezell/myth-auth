# Events Guide

The following events are thrown by the default configuration of Myth:Auth. These can be used to extend the
flow without having to modify the core files. 

To listen to an event, add a callback in **app/Config/Events.php**:

```php
use CodeIgniter\Events\Events;
use Myth\Auth\Entities\User;

Events::on('login', static function (User $user): void {
    log_message('info', 'User {id} logged in.', ['id' => $user->id]);
});

// Do not let anyone be added to group 1.
Events::on('beforeAddUserToGroup', static fn (int $userId, $groupId): bool => $groupId !== 1);
```

## Authentication

**login ($user)**

This is fired after a user successfully logs into the system, also when they are logged in by their remember-me
cookie. The User entity is passed in as the only argument.

**logout ($user)**

This is fired after a user has been logged out of the system. The user entity is the only argument. It is not fired
if the current user was not loaded before the call to `logout()`, see [Logging Out](authentication.md#logging-out).


## Authorization

These events are fired by the methods of the [authorization service](authorization.md). They are not fired when you
call the models directly, or when a new user gets a group from `withGroup()` or `$defaultUserGroup`.

**beforeAddUserToGroup ($userId, $groupId)**

Called before adding a user to the group. Returning false from your event action will stop the user from
being added to the group. 

**didAddUserToGroup ($userId, $groupId)**

Called immediately after adding a user to a group. 

**beforeRemoveUserFromGroup ($userId, $groupId)**

Called before removing a user from the group. Returning false from your event action will stop the user from
being removed.

**didRemoveUserFromGroup ($userId, $groupId)**

Called immediately after removing a user from a group. 

**beforeAddPermissionToUser ($userId, $permissionId)**

Called before adding a permission to the user. Returning false from your event action will stop the permission from
being added.

**didAddPermissionToUser ($userId, $permissionId)**

Called immediately after adding a permission to a user.

**beforeRemovePermissionFromUser ($userId, $permissionId)**

Called before removing a permission from the user. Returning false from your event action will stop execution.

No event is fired after a permission is removed from a user, or when permissions are added to or removed from a group.
