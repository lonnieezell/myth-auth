<?php

use CodeIgniter\Config\Factories;
use CodeIgniter\Cookie\Cookie;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\ControllerTestTrait;
use Config\Services;
use Config\Validation;
use Myth\Auth\Authentication\Passwords\ValidationRules;
use Myth\Auth\Controllers\AuthController;
use Myth\Auth\Models\LoginModel;
use Myth\Auth\Models\UserModel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuthTestCase;

/**
 * @internal
 */
final class LoginTest extends AuthTestCase
{
    use ControllerTestTrait;

    protected $refresh = true;

    protected function setUp(): void
    {
        $this->resetServices();

        parent::setUp();

        // Make sure our valiation rules include strong_password
        $vConfig             = new Validation();
        $vConfig->ruleSets[] = ValidationRules::class;
        $vConfig->ruleSets   = array_reverse($vConfig->ruleSets);
        Factories::injectMock('Config', 'Validation', $vConfig);

        // Make sure our routes are mapped
        $routes = service('routes');
        $routes->add('login', 'AuthController::login', ['as' => 'login']);
        $routes->add('register', 'AuthController::register', ['as' => 'register']);
        $routes->add('forgot', 'AuthController::forgot', ['as' => 'forgot']);
        $routes->add('reset-password', 'AuthController::resetPassword', ['as' => 'reset-password']);
        Services::injectMock('routes', $routes);

        $_SESSION = [];
    }

    public function testLoginDisplaysForm()
    {
        $result = $this->withUri(site_url('login'))
            ->controller(AuthController::class)
            ->execute('login');

        $this->assertTrue($result->isOK());

        /**
         * @see https://github.com/codeigniter4/CodeIgniter4/pull/6756
         *
         * @phpstan-ignore-next-line
         */
        $result->see('Login', 'h2');
    }

    public function testAttemptLoginValidationErrors()
    {
        $result = $this->withUri(site_url('login'))
            ->controller(AuthController::class)
            ->execute('attemptLogin');

        $this->assertTrue($result->isRedirect());
        $this->assertArrayHasKey('_ci_validation_errors', $_SESSION);
    }

    #[DataProvider('provideAttemptLoginSuccess')]
    public function testAttemptLoginSuccess(bool $remembering)
    {
        // Create user
        $user = [
            'username' => 'Joe Cool',
            'email'    => 'jc@example.com',
            'password' => 'xaH96AhjglK',
            'active'   => 1,
        ];
        $this->createUser($user);

        // Set form input
        $data = [
            'login'    => $user['username'],
            'password' => $user['password'],
            'remember' => 'on',
        ];
        $globals = [
            'request' => $data,
            'post'    => $data,
        ];

        $request = service('request', null, false);
        $this->setPrivateProperty($request, 'globals', $globals);

        // Just make sure since it's a default
        $config                   = config('Auth');
        $config->allowRemembering = $remembering;
        Factories::injectMock('Config', 'Auth', $config);

        $result = $this->withUri(site_url('login'))
            ->withRequest($request)
            ->controller(AuthController::class)
            ->execute('attemptLogin');

        $this->assertTrue($result->isRedirect());
        $this->assertSame(lang('Auth.loginSuccess'), $_SESSION['message']);
        $this->assertSame($remembering, $result->response()->hasCookie('remember'));
    }

    public static function provideAttemptLoginSuccess(): iterable
    {
        return [
            [true],
            [false],
        ];
    }

    /**
     * A user made with auth:create_user and given a password with
     * auth:set_password has to reset the password but has no reset
     * token. Logging in must send them to a reset form they can use.
     */
    public function testAttemptLoginWithForcedResetAndNoTokenMakesToken()
    {
        $users = model(UserModel::class);
        $user  = $this->createUser([
            'username' => 'Joe Cool',
            'email'    => 'jc@example.com',
            'password' => 'xaH96AhjglK',
            'active'   => 1,
        ]);
        $user->forcePasswordReset();
        // Setting a password clears the reset token, as auth:set_password does
        $user->password = 'xaH96AhjglK';
        $users->save($user);

        $this->assertEmpty($users->find($user->id)->reset_hash);

        $data = [
            'login'    => 'Joe Cool',
            'password' => 'xaH96AhjglK',
        ];
        $request = service('request', null, false);
        $this->setPrivateProperty($request, 'globals', ['request' => $data, 'post' => $data]);

        $result = $this->withUri(site_url('login'))
            ->withRequest($request)
            ->controller(AuthController::class)
            ->execute('attemptLogin');

        $saved = $users->find($user->id);

        $this->assertTrue($result->isRedirect());
        $this->assertNotEmpty($saved->reset_hash);
        $this->assertStringEndsWith('?token=' . $saved->reset_hash, $result->getRedirectUrl());
    }

    /**
     * A password login replaces an expired reset token with a new one.
     */
    public function testAttemptLoginWithForcedResetAndExpiredTokenMakesNewToken()
    {
        $users = model(UserModel::class);
        $user  = $this->createUser([
            'username' => 'Joe Cool',
            'email'    => 'jc@example.com',
            'password' => 'xaH96AhjglK',
            'active'   => 1,
        ]);
        $user->forcePasswordReset();
        $user->reset_expires = Time::now()->subMinutes(1);
        $users->save($user);
        $oldToken = $user->reset_hash;

        $data = [
            'login'    => 'Joe Cool',
            'password' => 'xaH96AhjglK',
        ];
        $request = service('request', null, false);
        $this->setPrivateProperty($request, 'globals', ['request' => $data, 'post' => $data]);

        $result = $this->withUri(site_url('login'))
            ->withRequest($request)
            ->controller(AuthController::class)
            ->execute('attemptLogin');

        $saved = $users->find($user->id);

        $this->assertTrue($result->isRedirect());
        $this->assertNotSame($oldToken, $saved->reset_hash);
        $this->assertGreaterThan(time(), $saved->reset_expires->getTimestamp());
        $this->assertStringEndsWith('?token=' . $saved->reset_hash, $result->getRedirectUrl());
    }

    /**
     * A user who has to reset their password must still be able
     * to log out.
     */
    public function testLogoutWithForcedPasswordReset()
    {
        $user = $this->createUser(['active' => 1]);
        $user->forcePasswordReset();
        model(UserModel::class)->save($user);

        $_SESSION['logged_in'] = $user->id;

        $result = $this->withUri(site_url('logout'))
            ->controller(AuthController::class)
            ->execute('logout');

        $this->assertTrue($result->isRedirect());
        $this->assertArrayNotHasKey('logged_in', $_SESSION);
    }

    /**
     * logout() deletes the remember-me cookie; the redirect
     * must carry that to the browser.
     */
    public function testLogoutDeletesRememberCookie()
    {
        $user = $this->createUser(['active' => 1]);

        $_SESSION['logged_in'] = $user->id;

        $result = $this->withUri(site_url('logout'))
            ->controller(AuthController::class)
            ->execute('logout');

        $this->assertTrue($result->isRedirect());

        $cookie = $result->response()->getCookie('remember');
        $this->assertInstanceOf(Cookie::class, $cookie);
        $this->assertSame('', $cookie->getValue());
        $this->assertTrue($cookie->isExpired());
    }

    /**
     * A user remembered by the cookie who opens the login page is
     * redirected; the renewed cookie must come with the redirect,
     * or the browser keeps the old, no longer valid one.
     */
    public function testLoginPageKeepsRenewedRememberCookie()
    {
        $user = $this->createUser(['active' => 1]);
        model(LoginModel::class)->rememberUser($user->id, 'sel-keep', hash('sha256', 'validator-keep'), date('Y-m-d H:i:s', time() + HOUR));

        $request = service('request', null, false);
        $this->setPrivateProperty($request, 'globals', ['cookie' => ['remember' => 'sel-keep:validator-keep']]);
        Services::injectMock('request', $request);

        $result = $this->withUri(site_url('login'))
            ->withRequest($request)
            ->controller(AuthController::class)
            ->execute('login');

        $this->assertTrue($result->isRedirect());

        $cookie = $result->response()->getCookie('remember');
        $this->assertInstanceOf(Cookie::class, $cookie);
        $this->assertStringStartsWith('sel-keep:', $cookie->getValue());
        $this->assertNotSame('sel-keep:validator-keep', $cookie->getValue());
        $this->assertFalse($cookie->isExpired());
    }

    /**
     * A user who resets their password lands on the login form. After
     * logging in they must not be sent back to the reset form, or to
     * any other page of this library.
     */
    #[DataProvider('provideLoginFormDoesNotReturnToAuthPages')]
    public function testLoginFormDoesNotReturnToAuthPages(string $previousPath)
    {
        $_SESSION['_ci_previous_url'] = site_url($previousPath);

        $this->withUri(site_url('login'))
            ->controller(AuthController::class)
            ->execute('login');

        $this->assertArrayNotHasKey('redirect_url', $_SESSION);
    }

    public static function provideLoginFormDoesNotReturnToAuthPages(): iterable
    {
        return [
            'reset form' => ['reset-password?token=abc123'],
            'forgot'     => ['forgot'],
            'register'   => ['register'],
            'login'      => ['login'],
        ];
    }

    /**
     * Any other previous page is still the place to return to.
     */
    public function testLoginFormReturnsToPreviousPage()
    {
        $_SESSION['_ci_previous_url'] = site_url('about');

        $this->withUri(site_url('login'))
            ->controller(AuthController::class)
            ->execute('login');

        $this->assertSame(site_url('about'), $_SESSION['redirect_url']);
    }

    /**
     * A protected page saved by the login filter is kept.
     */
    public function testLoginFormKeepsPageSavedByFilter()
    {
        $_SESSION['redirect_url']     = site_url('dashboard');
        $_SESSION['_ci_previous_url'] = site_url('reset-password');

        $this->withUri(site_url('login'))
            ->controller(AuthController::class)
            ->execute('login');

        $this->assertSame(site_url('dashboard'), $_SESSION['redirect_url']);
    }
}
