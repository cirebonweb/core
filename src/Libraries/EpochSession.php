<?php

declare(strict_types=1);

namespace Cirebonweb\Libraries;

use CodeIgniter\Shield\Authentication\Actions\ActionInterface;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Entities\UserIdentity;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Result;
use RuntimeException;
use Throwable;

/** Session-only adapter. Never mint a binding from an existing session or token. */
final class EpochSession extends Session
{
    private const KEY = 'crb_epoch_v1';
    private bool $attempting = false;
    private ?array $evidence = null;

    public function assertNativeModels(UserModel $provider): void
    {
        if ($this->provider !== $provider || $this->userIdentityModel !== model(UserIdentityModel::class)) {
            throw new RuntimeException('CORE auth epoch model instances changed after Shield initialization.');
        }
    }

    private static function denied(): Result
    {
        return new Result(['success' => false, 'reason' => lang('Auth.badAttempt')]);
    }

    public function attempt(array $credentials): Result
    {
        if ($this->attempting) {
            return self::denied();
        }
        try {
            AuthEpoch::connection($this->provider);
            $this->assertNativeModels($this->provider);
            if ($this->getUser() !== null) {
                return self::denied();
            }
            $this->removeSessionUserInfo();
            $this->attempting = true;
            $result = parent::attempt($credentials);
            if ($result->isOK() && $this->getUser() === null) {
                $this->removeSessionUserInfo();

                return self::denied();
            }

            return $result;
        } catch (Throwable) {
            $this->removeSessionUserInfo();
            log_message('warning', 'CORE auth epoch: password attempt did not finalize.');

            return self::denied();
        } finally {
            $this->attempting = false;
            $this->evidence = null;
        }
    }

    public function check(array $credentials): Result
    {
        if (! $this->attempting || $this->evidence !== null) {
            return self::denied();
        }
        $db = AuthEpoch::connection($this->provider);
        AuthEpoch::assertTransactional($db);
        $identifier = $credentials;
        unset($identifier['password']);
        if ($identifier === [] || ($credentials['password'] ?? '') === '') {
            return self::denied();
        }
        // This lookup is only for the candidate ID. Never reuse its credential data.
        $candidate = $this->provider->findByCredentials($identifier);
        if ($candidate === null) {
            $result = parent::check($credentials); // Keep Shield's dummy hash path.

            return $result->isOK() ? self::denied() : $result;
        }
        $id = (int) $candidate->id;
        if ($db->transDepth !== 0 || ! $db->transStatus() || ! $db->transBegin()) {
            return self::denied();
        }
        try {
            $users = AuthEpoch::table($db, config('Auth')->tables['users']);
            $lock = $db->query("SELECT id FROM {$users} WHERE id = ? FOR UPDATE", [$id]);
            if ($lock === false || $lock->getNumRows() !== 1) {
                return self::denied();
            }
            AuthEpoch::assertTransactional($db);
            if (($epoch = AuthEpoch::read($db, $id, true)) === null) {
                service('passwords')->verify($credentials['password'], config('Auth')->dummyPasswordHash);
                return self::denied();
            }
            $result = parent::check($credentials);
            $user = $result->extraInfo();
            if (! $result->isOK() || ! $user instanceof User || (int) $user->id !== $id
                || ! UserGrantTransaction::eligible($user) || ! $db->transStatus() || ! $db->transCommit()) {
                return self::denied();
            }
            $this->evidence = [$id, $epoch];

            return $result;
        } finally {
            if ($db->transDepth === 1) {
                $db->transRollback();
            }
        }
    }

    public function startLogin(User $user): void
    {
        $this->assertEvidence($user);
        // No account lock while Shield regenerates the SID.
        parent::startLogin($user);
        $this->assertEvidence($user);
        $this->setSessionUserKey(self::KEY, $this->evidence[1]);
    }

    public function completeLogin(User $user): void
    {
        $this->assertEvidence($user);
        if (! $this->matches((int) $user->id)) {
            throw new RuntimeException('Missing authentication binding.');
        }
        parent::completeLogin($user);
    }

    private function assertEvidence(User $user): void
    {
        $db = AuthEpoch::connection($this->provider);
        if (! $this->attempting || $this->evidence === null || $db->transDepth !== 0
            || $this->evidence !== [(int) $user->id, AuthEpoch::read($db, (int) $user->id)]) {
            throw new RuntimeException('Missing or superseded password evidence.');
        }
    }

    public function matches(int $id, bool $locked = false): bool
    {
        try {
            $db = AuthEpoch::connection($this->provider);
            $epoch = $this->getSessionUserKey(self::KEY);

            return ($locked ? $db->transDepth === 1 : $db->transDepth === 0)
                && $id > 0 && (string) $this->getSessionUserKey('id') === (string) $id
                && $this->getSessionUserKey('auth_action') === null && AuthEpoch::valid($epoch)
                && AuthEpoch::read($db, $id, $locked) === $epoch;
        } catch (Throwable) {
            log_message('warning', 'CORE auth epoch: session validation unavailable.');

            return false;
        }
    }

    public function getUser(): ?User
    {
        $id = (int) $this->getSessionUserKey('id');
        if (! $this->matches($id)) {
            return null;
        }
        $user = parent::getUser();

        return $user instanceof User && (int) $user->id === $id && UserGrantTransaction::eligible($user) ? $user : null;
    }

    public function loggedIn(): bool
    {
        return $this->getUser() !== null;
    }

    public function isAnonymous(): bool
    {
        return ! $this->loggedIn();
    }

    public function isPending(): bool
    {
        return false;
    }

    public function getPendingUser(): ?User
    {
        return null;
    }

    public function getAction(): ?ActionInterface
    {
        return null;
    }

    public function checkAction(UserIdentity $identity, string $token): bool
    {
        return false;
    }

    public function hasAction($userId = null): bool
    {
        return false;
    }

    public function startUpAction(string $type, User $user): bool
    {
        return false;
    }

    public function remember(bool $shouldRemember = true): Session
    {
        return parent::remember(false);
    }

    public function login(User $user): void
    {
        throw new RuntimeException('Direct login is unavailable in CORE auth epoch mode.');
    }

    public function loginById($userId): void
    {
        throw new RuntimeException('Direct login is unavailable in CORE auth epoch mode.');
    }

    public function recordActiveDate(): void
    {
        if ($this->loggedIn()) {
            parent::recordActiveDate();
        }
    }

    public function logout(): void
    {
        if ($this->loggedIn()) {
            parent::logout();
        } else {
            $this->removeSessionUserInfo();
        }
    }
}