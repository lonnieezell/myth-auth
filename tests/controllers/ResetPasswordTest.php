<?php

use CodeIgniter\Config\Factories;
use CodeIgniter\Test\ControllerTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Services;
use Config\Validation;
use Myth\Auth\Authentication\Passwords\ValidationRules;
use Myth\Auth\Controllers\AuthController;
use Myth\Auth\Models\UserModel;
use Tests\Support\AuthTestCase;

/**
 * @internal
 */
final class ResetPasswordTest extends AuthTestCase
{
    use ControllerTestTrait;

    protected $refresh = true;

    protected function setUp(): void
    {
        $this->resetServices();

        parent::setUp();

        // The reset form checks the new password with strong_password
        $validation = new Validation();
        array_unshift($validation->ruleSets, ValidationRules::class);
        Factories::injectMock('Config', 'Validation', $validation);

        // A successful reset redirects to the login page
        $routes = service('routes');
        $routes->add('login', 'AuthController::login', ['as' => 'login']);
        Services::injectMock('routes', $routes);

        $_SESSION = [];
    }

    /**
     * The code is cleared after a successful reset, so the same
     * link fails the second time. The user does exist, so the
     * message must not say that no user has that email.
     */
    public function testResetWithUsedCodeSaysCodeIsInvalid()
    {
        $this->createUser(['email' => 'jc@example.com', 'active' => 1]);

        $result = $this->postResetForm('jc@example.com', 'already-used-code');

        $this->assertTrue($result->isRedirect());
        $this->assertSame(lang('Auth.resetTokenInvalid'), $_SESSION['error']);
    }

    public function testResetWithWrongEmailSaysCodeIsInvalid()
    {
        $user = $this->createUser(['email' => 'jc@example.com', 'active' => 1]);
        $user->generateResetHash();
        model(UserModel::class)->save($user);

        $result = $this->postResetForm('someone@example.com', $user->reset_hash);

        $this->assertTrue($result->isRedirect());
        $this->assertSame(lang('Auth.resetTokenInvalid'), $_SESSION['error']);
    }

    public function testResetWithValidCodeChangesPassword()
    {
        $user = $this->createUser(['email' => 'jc@example.com', 'active' => 1]);
        $user->generateResetHash();
        model(UserModel::class)->save($user);

        $result = $this->postResetForm('jc@example.com', $user->reset_hash);

        $this->assertTrue($result->isRedirect());
        $this->assertSame(lang('Auth.resetSuccess'), $_SESSION['message']);
        $this->assertNull(model(UserModel::class)->find($user->id)->reset_hash);
    }

    /**
     * Sends the reset form with a strong new password.
     */
    private function postResetForm(string $email, string $code): TestResponse
    {
        $data = [
            'token'        => $code,
            'email'        => $email,
            'password'     => 'Kf8#mZq2-vLp',
            'pass_confirm' => 'Kf8#mZq2-vLp',
        ];

        $request = service('request', null, false);
        $this->setPrivateProperty($request, 'globals', ['request' => $data, 'post' => $data]);

        return $this->withUri(site_url('reset-password'))
            ->withRequest($request)
            ->controller(AuthController::class)
            ->execute('attemptReset');
    }
}
