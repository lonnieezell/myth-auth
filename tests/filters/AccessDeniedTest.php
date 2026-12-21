<?php

use CodeIgniter\Config\Services;
use CodeIgniter\Exceptions\HTTPExceptionInterface;
use Myth\Auth\Exceptions\ExceptionInterface;
use Myth\Auth\Exceptions\PermissionException;
use Myth\Auth\Filters\PermissionFilter;
use Myth\Auth\Filters\RoleFilter;
use Tests\Support\AuthTestCase;

/**
 * A logged-in user without the needed group or permission
 * must get "403 Forbidden", not "500 Internal Server Error".
 *
 * @internal
 */
final class AccessDeniedTest extends AuthTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();

        $_SESSION = [];
    }

    public function testPermissionExceptionIsHTTP403()
    {
        $exception = PermissionException::forNotEnoughPrivilege();

        // CodeIgniter uses the code of an HTTPExceptionInterface as the status code
        $this->assertInstanceOf(HTTPExceptionInterface::class, $exception);
        $this->assertInstanceOf(ExceptionInterface::class, $exception);
        $this->assertSame(403, $exception->getCode());
        $this->assertSame(lang('Auth.notEnoughPrivilege'), $exception->getMessage());
    }

    public function testRoleFilterWithoutGroupThrows403()
    {
        $this->loginNewUser();
        $this->createGroup(['name' => 'admins']);

        $this->expectException(PermissionException::class);
        $this->expectExceptionCode(403);
        $this->expectExceptionMessage(lang('Auth.notEnoughPrivilege'));

        (new RoleFilter())->before(Services::request(), ['admins']);
    }

    public function testRoleFilterWithGroupPasses()
    {
        $user = $this->loginNewUser();
        $group = $this->createGroup(['name' => 'admins']);
        $this->groups->addUserToGroup($user->id, $group->id);

        $this->assertNull((new RoleFilter())->before(Services::request(), ['admins']));
    }

    public function testPermissionFilterWithoutPermissionThrows403()
    {
        $this->loginNewUser();
        $this->createPermission(['name' => 'manage-users']);

        $this->expectException(PermissionException::class);
        $this->expectExceptionCode(403);
        $this->expectExceptionMessage(lang('Auth.notEnoughPrivilege'));

        (new PermissionFilter())->before(Services::request(), ['manage-users']);
    }

    /**
     * Creates a user and logs them in through the session.
     */
    private function loginNewUser()
    {
        $user = $this->createUser();

        $_SESSION = [
            'logged_in' => $user->id,
        ];

        return $user;
    }
}
