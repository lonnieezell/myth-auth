<?php

use CodeIgniter\Cookie\Cookie;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use Config\Services;
use Myth\Auth\Filters\LoginFilter;
use Myth\Auth\Filters\PermissionFilter;
use Myth\Auth\Filters\RoleFilter;
use Myth\Auth\Models\LoginModel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuthTestCase;

/**
 * When check() deletes an expired remember-me cookie, the redirect
 * to the login page must carry that deletion to the browser.
 *
 * @internal
 */
final class RedirectCookiesTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The filters redirect to the named login route
        $routes = service('routes');

        foreach (['login', 'logout', 'register', 'activate-account', 'resend-activate-account', 'forgot', 'reset-password'] as $name) {
            $routes->add($name, 'AuthController::login', ['as' => $name]);
        }

        Services::injectMock('routes', $routes);

        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $_SESSION = [];
    }

    /**
     * @param class-string<FilterInterface> $filter
     */
    #[DataProvider('provideRedirectToLoginDeletesExpiredRememberCookie')]
    public function testRedirectToLoginDeletesExpiredRememberCookie(string $filter)
    {
        $user = $this->createUser();
        model(LoginModel::class)->rememberUser($user->id, 'sel-old', hash('sha256', 'validator-old'), '2020-01-01 00:00:00');

        $response = (new $filter())->before($this->requestWithRememberCookie('sel-old:validator-old'), ['admins']);

        $this->assertInstanceOf(RedirectResponse::class, $response);

        $cookie = $response->getCookie('remember');
        $this->assertInstanceOf(Cookie::class, $cookie);
        $this->assertSame('', $cookie->getValue());
        $this->assertTrue($cookie->isExpired());
    }

    public static function provideRedirectToLoginDeletesExpiredRememberCookie(): iterable
    {
        return [
            'login'      => [LoginFilter::class],
            'role'       => [RoleFilter::class],
            'permission' => [PermissionFilter::class],
        ];
    }

    /**
     * The shared request, with the remember-me cookie and no session.
     */
    private function requestWithRememberCookie(string $value): RequestInterface
    {
        $request = service('request');
        $this->assertInstanceOf(RequestInterface::class, $request);

        $this->setPrivateProperty($request, 'globals', ['cookie' => ['remember' => $value]]);
        Services::injectMock('request', $request);

        return $request;
    }
}
