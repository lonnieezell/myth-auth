<div align="center">

<img src="docs/images/logo.svg" alt="Myth:Auth" width="280">

[![PHPUnit](https://github.com/lonnieezell/myth-auth/actions/workflows/phpunit.yml/badge.svg?branch=develop)](https://github.com/lonnieezell/myth-auth/actions/workflows/phpunit.yml)
[![PHPStan](https://github.com/lonnieezell/myth-auth/actions/workflows/phpstan.yml/badge.svg?branch=develop)](https://github.com/lonnieezell/myth-auth/actions/workflows/phpstan.yml)
[![Deptrac](https://github.com/lonnieezell/myth-auth/actions/workflows/deptrac.yml/badge.svg?branch=develop)](https://github.com/lonnieezell/myth-auth/actions/workflows/deptrac.yml)
[![Psalm](https://github.com/lonnieezell/myth-auth/actions/workflows/psalm.yml/badge.svg?branch=develop)](https://github.com/lonnieezell/myth-auth/actions/workflows/psalm.yml)
[![Coverage Status](https://coveralls.io/repos/github/lonnieezell/myth-auth/badge.svg?branch=develop)](https://coveralls.io/github/lonnieezell/myth-auth?branch=develop)

</div>

## Introduction

Flexible, Powerful, Secure auth package for CodeIgniter 4.

> **Notice:** As of [June 2022](https://forum.codeigniter.com/showthread.php?tid=82003) CodeIgniter now has an official
> Authentication library, [Shield](https://www.codeigniter.com/user_guide/libraries/official_packages.html#shield).
> If you are looking for an authentication solution for a new project then that is the recommended solution.
>
> Myth:Auth is actively maintained and will continue to be developed. Version 2.0 supports CodeIgniter 4.7 and PHP 8.2+,
> and new features are planned for future releases. If your project already uses Myth:Auth, you can stay on it.

## Requirements

- PHP 8.2+ (tested on PHP 8.2, 8.3, 8.4 and 8.5)
- CodeIgniter 4.7+

For older versions of PHP or CodeIgniter, use Myth:Auth 1.x.

## Features

This is meant to be a one-stop shop for 99% of your web-based authentication needs with CI4. It includes
the following primary features: 

- Password-based authentication with remember-me functionality for web apps
- Flat RBAC per NIST standards, described on the [NIST project page](https://csrc.nist.gov/Projects/Role-Based-Access-Control) and in [the NIST model](https://csrc.nist.gov/pubs/conference/2000/07/26/nist-model-for-rbac-towards-a-unified-standard/final).
- All views necessary for login, registration and forgotten password flows.
- Publish files to the main application via a CLI command for easy customization
- Debug Toolbar integration
- Email-based account verification

## Installation

Installation is best done via Composer. Assuming Composer is installed globally, run this command in the root folder of
your project:

```shell
composer require myth/auth
```

This will add the latest stable release of Myth:Auth as a module to your project.

For more information, see the [installation guide](docs/installation.md). It has step-by-step instructions for other
versions, installing without Composer, the initial setup and the first login.

### Upgrading

Be sure to check the [Changes Docs](https://github.com/lonnieezell/myth-auth/blob/develop/docs/_changes.md)
for necessary steps to take after upgrading versions. When upgrading from 1.x to 2.0, follow the
[Upgrading from 1.x to 2.0](https://github.com/lonnieezell/myth-auth/blob/develop/docs/_changes.md#upgrading-from-1x-to-20)
checklist.

## Overview

When first installed, Myth:Auth is set up to provide all of the basic authentication services 
for you, including new user registration, login/logout, and forgotten password flows.

The [usage guide](docs/usage.md) shows how to work with it:

| Topic | What you will find |
|---|---|
| [Routes](docs/usage.md#routes) | Change the addresses or the controller |
| [Views](docs/usage.md#views) | Use your own login and registration pages |
| [Services](docs/usage.md#services) | Authentication, authorization and password checks |
| [Helper functions](docs/usage.md#helper-functions) | `logged_in()`, `user()`, `in_groups()` and others |
| [Users](docs/usage.md#users) | The user entity and model, default group |
| [Restricting by route](docs/usage.md#restricting-by-route) | Protect pages by login, group or permission |
| [Remember me](docs/usage.md#remember-me), [caching](docs/usage.md#caching), [toolbar](docs/usage.md#toolbar) | Optional settings |
| [Customization](docs/extending.md) | Extend the models, the user entity and the views |

## Documentation

- [Installation](docs/installation.md)
- [Usage](docs/usage.md)
- [Authentication](docs/authentication.md)
- [Authorization](docs/authorization.md)
- [Auth Trait](docs/auth_trait.md)
- [CLI Commands](docs/commands.md)
- [Events](docs/events.md)
- [Extending](docs/extending.md)
- [Testing](docs/testing.md)
- [Changes and upgrading](docs/_changes.md)

## Support

Please ask your questions in [GitHub Discussions](https://github.com/lonnieezell/myth-auth/discussions) or on the
CodeIgniter [forum](https://forum.codeigniter.com/forumdisplay.php?fid=34). The project is maintained by volunteers,
so a reply may take some time.
