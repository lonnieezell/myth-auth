<?php

use CodeIgniter\Config\Factories;
use CodeIgniter\Test\StreamFilterTrait;
use Config\Services;
use Myth\Auth\Config\Auth;
use Myth\Auth\Models\UserModel;
use Tests\Support\AuthTestCase;
use Tests\Support\Entities\AppUser;
use Tests\Support\Models\AppUserModel;

/**
 * The library must use the model set in Config\Auth::$userProvider.
 *
 * @internal
 */
final class UserProviderTest extends AuthTestCase
{
    use StreamFilterTrait;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new class () extends Auth {
            public $userProvider = AppUserModel::class;
        };
        Factories::injectMock('Config', 'Auth', $config);
    }

    public function testDefaultIsModelOfLibrary()
    {
        $this->assertSame(UserModel::class, (new Auth())->userProvider);
    }

    public function testAuthenticationServiceUsesConfiguredModel()
    {
        $authentication = Services::authentication('local', null, null, false);

        $this->assertInstanceOf(AppUserModel::class, $this->getPrivateProperty($authentication, 'userModel'));
    }

    public function testAuthorizationServiceUsesConfiguredModel()
    {
        $authorization = Services::authorization(null, null, null, false);

        $this->assertInstanceOf(AppUserModel::class, $this->getPrivateProperty($authorization, 'userModel'));
    }

    public function testCreateAuthUserUsesConfiguredModel()
    {
        $this->assertInstanceOf(AppUser::class, $this->createAuthUser(false));
    }

    public function testCreateUserCommandUsesConfiguredModel()
    {
        command('auth:create_user joecool jc@example.com');

        $this->seeInDatabase('users', [
            'username'       => 'joecool',
            'email'          => 'jc@example.com',
            'status_message' => AppUserModel::MARK,
        ]);
    }

    public function testSetPasswordCommandUsesConfiguredModel()
    {
        $user = $this->createUser(['email' => 'jc@example.com']);

        command('auth:set_password jc@example.com xaH96AhjglK');

        $this->seeInDatabase('users', [
            'id'             => $user->id,
            'status_message' => AppUserModel::MARK,
        ]);
    }

    public function testActivateUserCommandUsesConfiguredModel()
    {
        $user = $this->createUser(['email' => 'jc@example.com', 'active' => 0]);

        command('auth:activate_user jc@example.com');

        $this->seeInDatabase('users', [
            'id'             => $user->id,
            'active'         => 1,
            'status_message' => AppUserModel::MARK,
        ]);
    }
}
