<?php

use CodeIgniter\Config\Factories;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\SiteURI;
use Config\App;
use Config\Services;
use Myth\Auth\Authentication\Activators\UserActivator;
use Myth\Auth\Authentication\Resetters\UserResetter;
use Myth\Auth\Config\Auth;
use Myth\Auth\Entities\User;
use Myth\Auth\Filters\LoginFilter;
use Myth\Auth\Filters\PermissionFilter;
use Myth\Auth\Filters\RoleFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuthTestCase;

/**
 * The library must use the application's own Config\Auth.
 *
 * The config here is a child class on purpose, as in an application.
 * An instance of the library's own class would be found by its full
 * name as well, and these tests would pass without the application's
 * config being used.
 *
 * @internal
 */
final class AppConfigTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $config = new class () extends Auth {
            public $minimumPasswordLength = 40;
            public $requireActivation     = UserActivator::class;
            public $activeResetter        = UserResetter::class;
            public $reservedRoutes        = ['login' => 'signin'];
            public $views                 = ['login' => 'App\Views\login'];
        };
        Factories::injectMock('Config', 'Auth', $config);

        // Load the library's routes again, now with this config
        $routes = Services::routes(false);
        $routes->loadRoutes();
        Services::injectMock('routes', $routes);

        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $_SESSION = [];
    }

    public function testPasswordsServiceUsesMinimumLength()
    {
        $user = new User(['username' => 'Joe Cool', 'email' => 'jc@example.com']);

        $this->assertFalse(Services::passwords(null, false)->check('xaH96AhjglK', $user));
    }

    public function testActivatorServiceUsesConfiguredClass()
    {
        $this->assertInstanceOf(UserActivator::class, Services::activator(null, false));
    }

    public function testResetterServiceUsesConfiguredClass()
    {
        $this->assertInstanceOf(UserResetter::class, Services::resetter(null, false));
    }

    public function testRoutesUseConfiguredAddress()
    {
        $this->assertSame('/signin', route_to('login'));
    }

    public function testMissingKeysGetDefaultValues()
    {
        /** @var Auth $config */
        $config = config('Auth');

        $this->assertSame('signin', $config->reservedRoutes['login']);
        $this->assertSame('reset-password', $config->reservedRoutes['reset-password']);
        $this->assertSame('App\Views\login', $config->views['login']);
        $this->assertSame('Myth\Auth\Views\emails\activation', $config->views['emailActivation']);

        $this->assertSame('/reset-password', route_to('reset-password'));
    }

    /**
     * The home page must not be taken for one of the library's pages,
     * which are open to guests.
     *
     * @param class-string<FilterInterface> $filter
     */
    #[DataProvider('provideGuestOnHomePageIsSentToConfiguredAddress')]
    public function testGuestOnHomePageIsSentToConfiguredAddress(string $filter)
    {
        $response = (new $filter())->before($this->requestTo('/'), ['admins']);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(site_url('signin'), $response->getHeaderLine('Location'));
    }

    public static function provideGuestOnHomePageIsSentToConfiguredAddress(): iterable
    {
        return [
            'login'      => [LoginFilter::class],
            'role'       => [RoleFilter::class],
            'permission' => [PermissionFilter::class],
        ];
    }

    public function testLoginFilterLetsGuestOpenLoginPage()
    {
        $this->assertNull((new LoginFilter())->before($this->requestTo('signin')));
    }

    /**
     * The shared request, for the given page.
     */
    private function requestTo(string $page): RequestInterface
    {
        $request = service('request');
        $this->assertInstanceOf(RequestInterface::class, $request);

        $this->setPrivateProperty($request, 'uri', new SiteURI(new App(), $page));
        Services::injectMock('request', $request);

        return $request;
    }
}
