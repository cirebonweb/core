<?php

declare(strict_types=1);

use Cirebonweb\Controllers\User\UserList;
use Cirebonweb\Libraries\AuthAvailability;
use Cirebonweb\Libraries\UserAccountAdministration;
use CodeIgniter\Config\Factories;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;

final class CrbAksesIntegrationTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('auth');
        Services::resetSingle('settings');
        $database = config('Database');
        if ($database->defaultGroup !== 'tests' || $database->tests['DBDriver'] !== 'SQLite3'
            || $database->tests['database'] !== ':memory:') {
            self::fail('Use a fresh appstarter with a SQLite3 in-memory tests connection.');
        }

        $db = db_connect('tests');
        $db->close();
        $db->resetDataCache();
        config('Security')->csrfProtection = 'session';
        $migrations = Services::migrations(null, $db, false);
        $migrations->setNamespace('CodeIgniter\\Settings')->latest('tests');
        $migrations->setNamespace('CodeIgniter\\Shield')->latest('tests');

        setting('AuthGroups.groups', ['reader' => ['title' => 'Reader'], 'editor' => ['title' => 'Editor']]);
        setting('AuthGroups.matrix', ['reader' => [], 'editor' => []]);
        setting('AuthGroups.permissions', ['demo.export' => 'Export']);
        setting('Auth.actions', ['register' => null, 'login' => null]);
        $session = setting('Auth.sessionConfig');
        $session['allowRemembering'] = false;
        setting('Auth.sessionConfig', $session);
        session()->remove($session['field']);

        Factories::injectMock('config', 'CrbMenu', new class {
            public array $menuApp = [['key' => 'public'], ['key' => 'session'], ['key' => 'restricted']];
        });
    }

    private function policy(array $modules, array $extra = []): void
    {
        Factories::injectMock('config', 'CrbAkses', (object) ($extra + ['modules' => $modules]));
    }

    private function actor(bool $active = true, ?string $status = null): User
    {
        $provider = model(UserModel::class);
        $id = $provider->insert(new User(['username' => 'fixture-user', 'active' => $active, 'status' => $status]));
        return $provider->findById($id);
    }

    private function sessionFor(User $user, bool $pending = false): void
    {
        $data = ['id' => $user->id];
        if ($pending) {
            $data['auth_action'] = 'fixture';
        }
        session()->set(setting('Auth.sessionConfig')['field'], $data);
    }

    public function testLegacyAnonymousMenuAndHelper(): void
    {
        $this->policy(['public' => [], 'session' => 'session', 'restricted' => ['editor']]);
        self::assertTrue(aksesModul('public'));
        self::assertTrue(aksesMenu('public'));
        self::assertFalse(aksesModul('session'));
        self::assertFalse(aksesMenu('session'));
        self::assertFalse(aksesModul('restricted'));
        self::assertFalse(aksesMenu('restricted'));
        self::assertFalse(aksesMenu('missing'));
    }

    public function testLegacySessionAndListIncludingShieldCaseMatching(): void
    {
        $user = $this->actor();
        $user->addGroup('reader', 'editor');
        $this->sessionFor($user);
        $this->policy(['public' => [], 'session' => 'session', 'restricted' => ['ghost', 'EDITOR'], 'other' => ['ghost']]);
        self::assertTrue(aksesModul('public'));
        self::assertTrue(aksesModul('session'));
        self::assertTrue(aksesMenu('session'));
        self::assertTrue(aksesModul('restricted'));
        self::assertTrue(aksesMenu('restricted'));
        self::assertFalse(aksesModul('other'));
    }

    public function testLegacyMissingModuleThrows(): void
    {
        $this->policy([]);
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Konfigurasi CrbAkses::$modules harus mendefinisikan modul "missing".');
        aksesModul('missing');
    }

    public function testLegacyActionChecksExplicitPermissionAndLevel(): void
    {
        $user = $this->actor();
        $user->addGroup('reader')->addPermission('demo.export');
        $this->sessionFor($user);
        $this->policy(['allowed' => ['reader'], 'other' => ['editor']]);

        self::assertTrue(crb_access_action('allowed', 'kelola', 'demo.export'));
        self::assertFalse(crb_access_action('allowed', 'kelola', 'demo.missing'));
        self::assertFalse(crb_access_action('allowed', 'invalid'));
        self::assertFalse(crb_access_action('other', 'lihat', 'demo.export'));
    }

    public function testLegacyInvalidGroupThrows(): void
    {
        $this->policy(['restricted' => [' ']]);
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Kebijakan group untuk modul "restricted" hanya boleh berisi nama group yang valid.');
        aksesModul('restricted');
    }

    public function testV2ExplicitLevelsAndIndividualShieldPermission(): void
    {
        $user = $this->actor();
        $user->addGroup('reader');
        $user->addPermission('demo.export');
        $this->sessionFor($user);
        $this->policy(['public' => 'public', 'restricted' => ['lihat' => ['reader'], 'kelola' => ['editor']], 'other' => ['editor']], ['accessVersion' => 2]);

        self::assertTrue(auth()->user()->can('demo.export'));
        self::assertSame(1, tingkatAkses('restricted'));
        self::assertTrue(aksesModul('restricted', 'lihat'));
        self::assertFalse(aksesModul('restricted', 'kelola'));
        self::assertSame(0, tingkatAkses('other'));
        self::assertFalse(aksesModul('restricted', 'write'));
        self::assertFalse(aksesModul('public'));
        self::assertTrue(aksesMenu('public'));

        $this->policy(['restricted' => ['reader']], ['accessVersion' => 2]);
        self::assertSame(2, tingkatAkses('restricted'));
        self::assertTrue(aksesModul('restricted', 'lihat'));
        self::assertTrue(aksesModul('restricted', 'kelola'));
    }

    public function testV2EffectiveSettingsAndInvalidVersionsFailClosed(): void
    {
        $user = $this->actor();
        $user->addGroup('reader');
        $this->sessionFor($user);
        $this->policy(['restricted' => ['reader']], ['accessVersion' => 2]);
        self::assertSame(2, tingkatAkses('restricted'));
        setting('AuthGroups.groups', ['editor' => ['title' => 'Editor']]);
        self::assertTrue(auth()->user()->inGroup('reader'));
        self::assertSame(0, tingkatAkses('restricted'));
        self::assertSame(0, tingkatAkses('missing'));

        foreach (['2', null, 3] as $version) {
            $this->policy(['public' => []], ['accessVersion' => $version]);
            self::assertFalse(aksesModul('public'));
            self::assertSame(0, tingkatAkses('public'));
        }

        Factories::injectMock('config', 'CrbAkses', new class {
            public int $accessVersion;
            public array $modules = ['public' => []];
        });
        self::assertFalse(aksesModul('public'));
        self::assertFalse(aksesModul('public', 'lihat'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('unusableSessions')]
    public function testV2InvalidActorHasOnlyPublicView(bool $active, ?string $status, bool $pending): void
    {
        $user = $this->actor($active, $status);
        $user->addGroup('reader');
        $this->sessionFor($user, $pending);
        $this->policy(['public' => 'public', 'session' => 'session', 'restricted' => ['reader']], [
            'accessVersion' => 2, 'global' => ['kelola' => ['reader']],
        ]);
        self::assertSame(1, tingkatAkses('public'));
        self::assertSame(0, tingkatAkses('session'));
        self::assertSame(0, tingkatAkses('restricted'));
    }

    public function testV2AccountAdministrationRespectsDelegationPermissionAndAudit(): void
    {
        setting('AuthGroups.groups', ['owner' => ['title' => 'Owner'], 'reader' => ['title' => 'Reader'], 'operator' => ['title' => 'Operator']]);
        setting('AuthGroups.permissions', ['users.create' => 'Create', 'users.edit' => 'Edit']);
        setting('AuthGroups.matrix', ['owner' => ['users.create', 'users.edit'], 'reader' => [], 'operator' => []]);
        $owner = $this->actor();
        $owner->addGroup('owner');
        $provider = model(UserModel::class);
        $id = $provider->insert(new User(['username' => 'ordinary-user', 'active' => true]));
        $reader = $provider->findById($id);
        $reader->addGroup('reader');
        $reader->createEmailIdentity(['email' => 'ordinary@example.test', 'password' => 'fixture-password']);
        $admin = new \Cirebonweb\Libraries\UserAccountAdministration();
        $modules = ['vendor.user-list' => ['owner']];
        $extra = ['accessVersion' => 2, 'userAccountAdministration' => true,
            'userGroupDelegation' => ['protected' => ['owner', 'operator'], 'byActorGroup' => ['owner' => ['reader']]]];

        $this->policy($modules, $extra);
        self::assertSame(['reader' => 'Reader'], $admin->options($owner, 'users.create'));
        self::assertTrue($admin->targetAllowed($owner, $reader));
        $identities = $reader->getIdentities();
        $reader->setIdentities([...$identities, new \CodeIgniter\Shield\Entities\UserIdentity(['type' => 'access_token'])]);
        self::assertFalse($admin->targetAllowed($owner, $reader));
        $reader->setIdentities($identities);
        self::assertFalse($admin->targetAllowed($owner, $owner));
        self::assertFalse($admin->targetAllowed($reader, $owner));
        $reader->addPermission('users.edit');
        self::assertFalse($admin->targetAllowed($owner, $reader));
        $reader->removePermission('users.edit');
        $reader->syncGroups('operator');
        self::assertFalse($admin->targetAllowed($owner, $reader));
        $reader->syncGroups('reader');
        $provider->update($id, ['status' => 'banned', 'active' => false]);
        $disabled = $provider->findById($id);
        self::assertFalse($admin->targetAllowed($owner, $disabled));
        self::assertTrue($admin->targetAllowed($owner, $disabled, true));

        $this->policy(['vendor.user-list' => ['lihat' => ['owner']]], $extra);
        self::assertSame([], $admin->options($owner, 'users.create'));
        $this->policy($modules, ['userAccountAdministration' => false] + $extra);
        self::assertSame([], $admin->options($owner, 'users.create'));
        $this->policy($modules, ['userAuditEnabled' => true] + $extra);
        self::assertSame([], $admin->options($owner, 'users.create'));
    }

    public function testAuthenticationAvailabilityRequiresBothPolicyCeilingsAndExactSiteSwitch(): void
    {
        $auth = config('Auth');
        $previous = $auth->allowMagicLinkLogins;
        try {
            $this->policy([], ['accessVersion' => 2]);
            $auth->allowMagicLinkLogins = true;
            setting('Auth.allowMagicLinkLogins', true);
            setting('App.authMagicLink', 'true');
            self::assertTrue(AuthAvailability::permitted('authMagicLink'));
            self::assertTrue(AuthAvailability::open('authMagicLink'));
            foreach (['false', true, '1'] as $closed) {
                setting('App.authMagicLink', $closed);
                self::assertTrue(AuthAvailability::permitted('authMagicLink'));
                self::assertFalse(AuthAvailability::open('authMagicLink'));
            }

            setting('App.authMagicLink', 'true');
            setting('Auth.allowMagicLinkLogins', false);
            self::assertFalse(AuthAvailability::permitted('authMagicLink'));
            self::assertFalse(AuthAvailability::open('authMagicLink'));
            setting('Auth.allowMagicLinkLogins', true);
            $auth->allowMagicLinkLogins = false;
            self::assertFalse(AuthAvailability::permitted('authMagicLink'));
            self::assertFalse(AuthAvailability::open('authMagicLink'));

            $auth->allowMagicLinkLogins = true;
            $this->policy([], ['accessVersion' => 2, 'userAuditEnabled' => true]);
            self::assertFalse(AuthAvailability::permitted('authMagicLink'));
            self::assertFalse(AuthAvailability::open('authMagicLink'));
            self::assertFalse(AuthAvailability::permitted('unknown'));
            self::assertFalse(AuthAvailability::open('unknown'));
        } finally {
            $auth->allowMagicLinkLogins = $previous;
        }
    }

    public function testRegistrationRejectsPrivilegedOrUnregisteredDefaultGroup(): void
    {
        $auth = config('Auth');
        $previous = $auth->allowRegistration;
        try {
            $auth->allowRegistration = true;
            setting('Auth.allowRegistration', true);
            setting('App.authRegistration', 'true');
            setting('AuthGroups.defaultGroup', 'reader');
            $this->policy([], ['accessVersion' => 2]);
            self::assertTrue(AuthAvailability::permitted('authRegistration'));
            self::assertTrue(AuthAvailability::open('authRegistration'));

            setting('App.authRegistration', 'false');
            self::assertTrue(AuthAvailability::permitted('authRegistration'));
            self::assertFalse(AuthAvailability::open('authRegistration'));
            setting('App.authRegistration', 'true');

            setting('AuthGroups.defaultGroup', 'missing');
            self::assertFalse(AuthAvailability::open('authRegistration'));
            setting('AuthGroups.defaultGroup', 'reader');
            setting('AuthGroups.matrix', ['reader' => ['demo.export'], 'editor' => []]);
            self::assertFalse(AuthAvailability::open('authRegistration'));
            setting('AuthGroups.matrix', ['reader' => [], 'editor' => []]);

            $deniedPolicies = [
                ['modules' => [], 'userGroupDelegation' => ['protected' => ['reader']]],
                ['modules' => [], 'userGroupDelegation' => ['byActorGroup' => ['reader' => ['editor']]]],
                ['modules' => [], 'userGrantAdministration' => ['byActorGroup' => ['reader' => []]]],
                ['modules' => [], 'global' => ['kelola' => ['reader']]],
                ['modules' => ['vendor.user-list' => ['reader']]],
                ['modules' => ['vendor.user-list' => ['kelola' => ['reader']]]],
            ];
            foreach ($deniedPolicies as $policy) {
                $this->policy($policy['modules'], ['accessVersion' => 2] + $policy);
                self::assertFalse(AuthAvailability::permitted('authRegistration'));
                self::assertFalse(AuthAvailability::open('authRegistration'));
            }

            $this->policy([], ['accessVersion' => 2]);
            setting('AuthGroups.groups', ['admin' => ['title' => 'Admin']]);
            setting('AuthGroups.matrix', ['admin' => []]);
            setting('AuthGroups.defaultGroup', 'admin');
            self::assertFalse(AuthAvailability::open('authRegistration'));
        } finally {
            $auth->allowRegistration = $previous;
        }
    }

    /** @dataProvider invalidOrdinaryAccountInputs */
    public function testOrdinaryAccountRejectsInvalidInputBeforeWriting(string $action, array $input, int $status): void
    {
        // Use the published APP base rather than stubbing the JSON/AJAX contract.
        if (! class_exists(\App\Controllers\BaseController::class, false)) {
            $core = getenv('CRB_TEST_CORE') ?: dirname(__DIR__, 2);
            require $core . '/src/Publish/Controllers/BaseController.php';
        }

        setting('AuthGroups.permissions', ['users.create' => 'Create', 'users.edit' => 'Edit']);
        setting('AuthGroups.matrix', ['editor' => ['users.create', 'users.edit'], 'reader' => []]);
        $actor = $this->actor();
        $actor->addGroup('editor');
        $this->sessionFor($actor);
        $this->policy(['vendor.user-list' => ['editor']], [
            'accessVersion' => 2,
            'userAccountAdministration' => true,
            'userGroupDelegation' => ['protected' => ['editor'], 'byActorGroup' => ['editor' => ['reader']]],
        ]);
        self::assertSame(['reader' => 'Reader'], (new UserAccountAdministration())->options(
            crb_access_actor(), $action === 'simpan' ? 'users.create' : 'users.edit',
        ));

        $db = db_connect('tests');
        $tables = config('Auth')->tables;
        $snapshot = static fn (): array => array_map(
            static fn (string $key): array => $db->table($tables[$key])->get()->getResultArray(),
            ['users', 'identities', 'groups_users', 'permissions_users'],
        );
        $before = $snapshot();

        $request = Services::incomingrequest(config('App'), false);
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $previousPost = $request->getPost();
        // CI4 reuses validation services within this process, unlike separate HTTP requests.
        Services::resetSingle('validation');
        try {
            $request->setGlobal('post', $input + ['username' => 'ordinary-user', 'email' => 'ordinary@example.test']);
            $controller = new UserList();
            $controller->initController($request, Services::response(null, false), Services::logger());
            $response = $controller->{$action}();
        } finally {
            $request->setGlobal('post', $previousPost);
            Services::resetSingle('validation');
        }

        self::assertSame($status, $response->getStatusCode());
        $body = json_decode($response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertFalse($body['success']);
        self::assertArrayNotHasKey('data', $body);
        self::assertSame($before, $snapshot());
    }

    public static function invalidOrdinaryAccountInputs(): iterable
    {
        yield 'create with array instead of scalar' => ['simpan', ['email' => ['ordinary@example.test']], 400];
        yield 'create requires password' => ['simpan', ['group' => ['reader']], 422];
        yield 'create rejects different confirmation' => ['simpan', [
            'group' => ['reader'], 'password' => 'fixture-password', 'password_confirm' => 'other-password',
        ], 422];
        $confirmed = ['password' => 'fixture-password', 'password_confirm' => 'fixture-password'];
        yield 'edit rejects malformed target' => ['update', ['id' => '1x'] + $confirmed, 400];
        yield 'edit cannot update groups' => ['update', ['id' => '2', 'group' => ['reader']] + $confirmed, 400];
        yield 'edit rejects missing confirmation for a new password' => ['update', [
            'id' => '2', 'password' => 'fixture-password',
        ], 422];
    }

    public static function unusableSessions(): iterable
    {
        yield 'pending' => [true, null, true];
        yield 'inactive' => [false, null, false];
        yield 'banned' => [true, 'banned', false];
    }
}