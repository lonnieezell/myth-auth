<?php

use CodeIgniter\Debug\Exceptions;
use CodeIgniter\HTTP\RequestInterface;
use Config\Exceptions as ExceptionsConfig;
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

    public function testPermissionExceptionIsAnsweredWith403()
    {
        $exception = PermissionException::forNotEnoughPrivilege();

        $this->assertSame(403, $exception->getCode());
        $this->assertSame(lang('Auth.notEnoughPrivilege'), $exception->getMessage());

        // The HTTP status code that CodeIgniter's exception handler picks
        $determineCodes = $this->getPrivateMethodInvoker(new Exceptions(new ExceptionsConfig()), 'determineCodes');
        $codes          = $determineCodes($exception);

        $this->assertSame(403, $codes[0]);
    }

    public function testRoleFilterWithoutGroupThrows403()
    {
        $this->loginNewUser();
        $this->createGroup(['name' => 'admins']);

        $this->expectException(PermissionException::class);
        $this->expectExceptionCode(403);
        $this->expectExceptionMessage(lang('Auth.notEnoughPrivilege'));

        (new RoleFilter())->before($this->request(), ['admins']);
    }

    public function testRoleFilterWithGroupPasses()
    {
        $user  = $this->loginNewUser();
        $group = $this->createGroup(['name' => 'admins']);
        $this->groups->addUserToGroup($user->id, $group->id);

        $this->assertNull((new RoleFilter())->before($this->request(), ['admins']));
    }

    public function testPermissionFilterWithoutPermissionThrows403()
    {
        $this->loginNewUser();
        $this->createPermission(['name' => 'manage-users']);

        $this->expectException(PermissionException::class);
        $this->expectExceptionCode(403);
        $this->expectExceptionMessage(lang('Auth.notEnoughPrivilege'));

        (new PermissionFilter())->before($this->request(), ['manage-users']);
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

    /**
     * The current request, typed for the filters.
     */
    private function request(): RequestInterface
    {
        $request = service('request');
        $this->assertInstanceOf(RequestInterface::class, $request);

        return $request;
    }
}
