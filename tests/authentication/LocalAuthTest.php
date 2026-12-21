<?php

use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\I18n\Time;
use Myth\Auth\Authentication\LocalAuthenticator;
use Myth\Auth\Config\Services;
use Myth\Auth\Exceptions\AuthException;
use Myth\Auth\Models\LoginModel;
use Myth\Auth\Models\UserModel;
use Tests\Support\AuthTestCase;

/**
 * @internal
 */
final class LocalAuthTest extends AuthTestCase
{
    /**
     * @var LocalAuthenticator
     */
    protected $auth;

    /**
     * @var bool
     */
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->auth = Services::authentication('local');
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $_SESSION = [];
    }

    public function testValidateNoPassword()
    {
        $this->hasInDatabase('users', [
            'email'         => 'fred@example.com',
            'password_hash' => 'secret',
        ]);

        $this->assertFalse($this->auth->validate(['email' => 'fred@example.com', 'foo' => 'bar']));
    }

    public function testValidateOneCredential()
    {
        $this->hasInDatabase('users', [
            'email'         => 'fred@example.com',
            'password_hash' => 'secret',
        ]);

        $this->assertFalse($this->auth->validate(['password' => 'fred@example.com']));
    }

    public function testValidateInvalidCredential()
    {
        $this->expectException(AuthException::class);

        $this->hasInDatabase('users', [
            'email'         => 'fred@example.com',
            'password_hash' => 'secret',
        ]);

        $this->assertFalse($this->auth->validate(['password' => 'fred@example.com', 'foo' => 'bar']));
    }

    public function testValidateUserNotFound()
    {
        $this->assertFalse($this->auth->validate(['email' => 'fred@example.com', 'password' => 'bar']));
        $this->assertSame(lang('Auth.badAttempt'), $this->auth->error());
    }

    public function testValidateBadPassword()
    {
        $this->createUser();

        $this->assertFalse($this->auth->validate(['email' => 'fred@example.com', 'password' => 'bar']));
        $this->assertSame(lang('Auth.invalidPassword'), $this->auth->error());
    }

    public function testValidateSuccess()
    {
        $user = $this->createUser();

        // Should return a boolean
        $this->assertTrue($this->auth->validate(['email' => 'fred@example.com', 'password' => 'secret']));

        // It should return a user instance
        $foundUser = $this->auth->validate(['email' => 'fred@example.com', 'password' => 'secret'], true);
        $this->assertSame($user->email, $foundUser->email);
    }

    public function testCheckNotRemembered()
    {
        $_SESSION = [];
        $this->createUser();

        $this->assertFalse($this->auth->check());
    }

    public function testCheckWithForcedPasswordReset()
    {
        $users = model(UserModel::class);
        $user  = $this->createUser();
        $user->forcePasswordReset();
        $users->save($user);

        $_SESSION = [
            'logged_in' => $user->id,
        ];
        $this->assertNotEmpty($user->reset_hash);
        $this->expectException(RedirectException::class);
        $this->expectExceptionMessage(route_to('reset-password') . '?token=' . $user->reset_hash);

        $this->auth->check();

        unset($_SESSION['logged_in']);
    }

    public function testCheckWithForcedPasswordResetAndNoTokenLogsOut()
    {
        $users = model(UserModel::class);
        $user  = $this->createUser();
        $user->forcePasswordReset();
        // Setting a password clears the reset token, as auth:set_password does
        $user->password = 'secret';
        $users->save($user);

        $_SESSION = [
            'logged_in' => $user->id,
        ];

        $url = $this->checkRedirectURL();

        $this->assertSame((string) route_to('login'), $url);
        $this->assertArrayNotHasKey('logged_in', $_SESSION);
        $this->assertNull($this->auth->user());
        $this->assertSame(lang('Auth.resetTokenExpired'), $_SESSION['error']);

        // A session is not enough to get a new token
        $this->assertEmpty($users->find($user->id)->reset_hash);
    }

    public function testCheckWithForcedPasswordResetAndExpiredTokenLogsOut()
    {
        $users = model(UserModel::class);
        $user  = $this->createUser();
        $user->forcePasswordReset();
        $user->reset_expires = Time::now()->subMinutes(1);
        $users->save($user);
        $oldToken = $user->reset_hash;

        $_SESSION = [
            'logged_in' => $user->id,
        ];

        $url = $this->checkRedirectURL();

        $this->assertSame((string) route_to('login'), $url);
        $this->assertArrayNotHasKey('logged_in', $_SESSION);

        // A session is not enough to get a new token
        $this->assertSame($oldToken, $users->find($user->id)->reset_hash);
    }

    public function testCheckRememberedWithValidToken()
    {
        $user = $this->createUser();
        $this->rememberWithToken($user->id, 'sel1', 'validator1', date('Y-m-d H:i:s', time() + HOUR));

        $this->assertTrue($this->auth->check());
        $this->assertSame((int) $user->id, (int) $this->auth->id());

        // The token was used, so it gets a new validator
        $token = model(LoginModel::class)->getRememberToken('sel1');
        $this->assertNotSame(hash('sha256', 'validator1'), $token->hashedValidator);
    }

    public function testCheckRememberedWithExpiredToken()
    {
        $user = $this->createUser();
        $this->rememberWithToken($user->id, 'sel2', 'validator2', '2020-01-01 00:00:00');

        $this->assertFalse($this->auth->check());
        $this->assertNull($this->auth->user());
        $this->assertArrayNotHasKey('logged_in', $_SESSION);

        // The expired token is removed, not renewed
        $this->dontSeeInDatabase('auth_tokens', ['selector' => 'sel2']);
    }

    /**
     * Stores a remember-me token and sends its cookie
     * with the request, without a session.
     */
    private function rememberWithToken(int $userId, string $selector, string $validator, string $expires): void
    {
        model(LoginModel::class)->rememberUser($userId, $selector, hash('sha256', $validator), $expires);

        $request = service('request', null, false);
        $this->setPrivateProperty($request, 'globals', ['cookie' => ['remember' => $selector . ':' . $validator]]);
        Services::injectMock('request', $request);

        $_SESSION = [];
    }

    /**
     * Runs check() for a user who has to reset their password and
     * returns the URL it redirects to.
     */
    private function checkRedirectURL(): string
    {
        try {
            $this->auth->check();
        } catch (RedirectException $e) {
            return $e->getMessage();
        }

        $this->fail('check() did not redirect to the password reset form.');
    }
}
