<?php

use CodeIgniter\Config\Factories;
use CodeIgniter\Test\ControllerTestTrait;
use Config\Services;
use Config\Validation;
use Myth\Auth\Authentication\Activators\ActivatorInterface;
use Myth\Auth\Authentication\Passwords\ValidationRules;
use Myth\Auth\Authentication\Resetters\ResetterInterface;
use Myth\Auth\Config\Auth;
use Myth\Auth\Controllers\AuthController;
use Tests\Support\AuthTestCase;
use Tests\Support\Entities\AppUser;
use Tests\Support\Models\AppUserModel;

/**
 * The pages must use the model set in Config\Auth::$userProvider.
 *
 * @internal
 */
final class OwnUserModelTest extends AuthTestCase
{
    use ControllerTestTrait;

    protected function setUp(): void
    {
        $this->resetServices();

        parent::setUp();

        $config = new class () extends Auth {
            public $userProvider = AppUserModel::class;
        };
        Factories::injectMock('Config', 'Auth', $config);

        // The forms check the password with strong_password
        $validation = new Validation();
        array_unshift($validation->ruleSets, ValidationRules::class);
        Factories::injectMock('Config', 'Validation', $validation);

        // The controller redirects to the library's own pages
        $routes = Services::routes(false);
        $routes->loadRoutes();
        Services::injectMock('routes', $routes);

        $_SESSION = [];
    }

    public function testRegister()
    {
        $activator = $this->createMock(ActivatorInterface::class);
        $activator->expects($this->once())->method('send')->willReturn(true);
        Services::injectMock('activator', $activator);

        $this->submit('attemptRegister', [
            'username'     => 'Joe Cool',
            'email'        => 'jc@example.com',
            'password'     => 'xaH96AhjglK',
            'pass_confirm' => 'xaH96AhjglK',
        ]);

        $this->assertSame(lang('Auth.activationSuccess'), $_SESSION['message']);
        $this->seeInDatabase('users', [
            'email'          => 'jc@example.com',
            'status_message' => AppUserModel::MARK,
        ]);
    }

    public function testForgotPassword()
    {
        $user = $this->createUser(['email' => 'jc@example.com', 'active' => 1]);

        $resetter = $this->createMock(ResetterInterface::class);
        $resetter->expects($this->once())
            ->method('send')
            ->with($this->isInstanceOf(AppUser::class))
            ->willReturn(true);
        Services::injectMock('resetter', $resetter);

        $this->submit('attemptForgot', ['email' => 'jc@example.com']);

        $this->assertSame(lang('Auth.forgotEmailSent'), $_SESSION['message']);
        $this->seeInDatabase('users', [
            'id'             => $user->id,
            'status_message' => AppUserModel::MARK,
        ]);
    }

    public function testResetPassword()
    {
        $user = $this->createUser(['email' => 'jc@example.com', 'active' => 1]);
        $user->generateResetHash();
        $this->users->save($user);

        $this->submit('attemptReset', [
            'token'        => $user->reset_hash,
            'email'        => 'jc@example.com',
            'password'     => 'xaH96AhjglK',
            'pass_confirm' => 'xaH96AhjglK',
        ]);

        $this->assertSame(lang('Auth.resetSuccess'), $_SESSION['message']);
        $this->seeInDatabase('users', [
            'id'             => $user->id,
            'status_message' => AppUserModel::MARK,
        ]);
    }

    public function testActivateAccount()
    {
        $user = $this->createUser([
            'email'         => 'jc@example.com',
            'active'        => 0,
            'activate_hash' => 'activate-code',
        ]);

        $this->submit('activateAccount', ['token' => 'activate-code']);

        $this->assertSame(lang('Auth.registerSuccess'), $_SESSION['message']);
        $this->seeInDatabase('users', [
            'id'             => $user->id,
            'active'         => 1,
            'status_message' => AppUserModel::MARK,
        ]);
    }

    public function testResendActivation()
    {
        $this->createUser([
            'email'         => 'jc@example.com',
            'active'        => 0,
            'activate_hash' => 'activate-code',
        ]);

        $activator = $this->createMock(ActivatorInterface::class);
        $activator->expects($this->once())
            ->method('send')
            ->with($this->isInstanceOf(AppUser::class))
            ->willReturn(true);
        Services::injectMock('activator', $activator);

        $this->submit('resendActivateAccount', ['login' => 'jc@example.com']);

        $this->assertSame(lang('Auth.activationSuccess'), $_SESSION['message']);
    }

    /**
     * Calls the controller with the given form fields or query parameters,
     * and checks that it answers with a redirect.
     */
    private function submit(string $method, array $data): void
    {
        $request = service('request', null, false);
        $this->setPrivateProperty($request, 'globals', [
            'request' => $data,
            'post'    => $data,
            'get'     => $data,
        ]);

        $result = $this->withUri(site_url('login'))
            ->withRequest($request)
            ->controller(AuthController::class)
            ->execute($method);

        $this->assertTrue($result->isRedirect());
    }
}
