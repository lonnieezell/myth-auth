# CLI Commands

**Myth:Auth** provides a few command line tools to make managing users and groups easier.

## Publish

	php spark auth:publish

The `publish` command integrates module components into an existing CodeIgniter 4 project.
When run, you will be prompted about each component (Migration, Entities, Models, Controller, Views, Filters, Config and Language)
if you would like to merge them into your project. Most components will run in-place via
Composer or manual autoloading (see also [Autoloading](https://codeigniter.com/user_guide/concepts/autoloader.html)
in the CodeIgniter User Guide) but if you need to change code that cannot be extended then
publishing is the easiest way to do it. `publish` will take care of copying the file into
place and updating namespaces accordingly.

The library only uses a published `UserModel` when it is set as `$userProvider` in **app/Config/Auth.php**. If you publish
both the models and the config file, this is done for you. See [Extending](extending.md#the-user-model).

### Arguments

`publish` accepts no arguments.

### Options

* `-f`: Overwrite all existing files without asking

## Create User

	php spark auth:create_user [username] [email]

The `create_user` command will add a new user record to the database. The user is active from the start, but gets a random
password that is not shown, and is marked to reset their password. To let them in, do one of the following:

* ask the user to set a password themselves with the "forgot password" form;
* set a password with [auth:set_password](#set-password) and give it to the user. They will have to change it right after
  they log in with it.

`create_user` will prompt for missing fields but can also accept them directly making it easy to batch load users from a
file, script, or data stream. Users are added through the [user model](extending.md#the-user-model) and thus are subject to its
validation rules and casts.

In code, create a `User` entity and save it with the user model:

```php
	$user = new \Myth\Auth\Entities\User([
		'username' => 'jane',
		'email'    => 'jane@example.com',
		'password' => $password,
	]);
	$user->activate();

	model(config('Auth')->userProvider)->insert($user);
```

### Arguments

* `username`: A valid, unique username (3 to 30 characters: letters, numbers, spaces and some punctuation)
* `email`: A valid, unique email address

## Create Group

	php spark auth:create_group [name] [description]

The `create_group` command will add a new group record to the database. The `name` and
`description` parameters will both be prompted for if missing. Afterwards this command will list all
the groups from the database by calling `list_groups`.

In code, use [`createGroup()`](authorization.md#creategroup). There are no commands to create permissions or to add users to
groups; use [`createPermission()`](authorization.md#createpermission) and [`addUserToGroup()`](authorization.md#addusertogroup).

### Arguments

* `name`: A valid, unique group name (maximum length 255)
* `description`: **(optional)** A valid description (maximum length 255)

## List Groups

	php spark auth:list_groups

The `list_groups` command displays all the groups in the database in a neatly ordered table.

### Arguments

`list_groups` accepts no arguments.

## List Users

	php spark auth:list_users

The `list_users` command displays the ID, username and email of all users in a neatly ordered table.

### Arguments

`list_users` accepts no arguments.

## Set Password

	php spark auth:set_password [identity] [password]

The `set_password` command will set a new password for provided `identity` argument. The `identity` and `password` arguments will both be prompted for if missing.
If the `identity` value passed by the user does not exist, you will get an error message: **User with identity: {identity} not found**.
If the operation succeeds, you will get success message: **Password successfully set for user with identity: {identity}**.
If the operation fails, you will get an error message: **Failed to set password for user with identity: {identity}**.

The command does not check the strength of the password. If the user is marked to reset their password, they still have to do
so after they log in. In code, see [Changing a password](authentication.md#changing-a-password).

### Arguments
The `set_password` command accepts two required arguments:

* `identity`: A valid identity (username or email)
* `password`: The new password

## Activate User

	php spark auth:activate_user [identity]

The `activate_user` command will activate the existing user for provided `identity`. The `identity` argument will be prompted for if missing.
If the `identity` value passed by the user does not exist, you will get an error message: **User with identity: {identity} not found**.
If the operation succeeds, you will get success message: **Sucessfuly activated the user with identity: {identity}**.
If the operation fails, you will get an error message: **Failed to activate the user with identity: {identity}**.

For the other ways to activate a user, see [User account activation](authentication.md#user-account-activation).

### Arguments

* `identity`: A valid identity (username or email)

## Hash Password

	php spark auth:hash_password [password]

The `hash_password` command hashes the password given by the user and prints it to the console as green colored text. In code, use `\Myth\Auth\Password::hash($password)`. The `password` argument will be prompted for if missing.

### Arguments

* `password`: The password to hash
