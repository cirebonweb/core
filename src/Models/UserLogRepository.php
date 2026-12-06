<?php

declare(strict_types=1);

namespace Cirebonweb\Models;

use Cirebonweb\Libraries\UserAudit;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;

/** Internal only. Caller must authorize the target before calling this method. */
final class UserLogRepository
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    /**
     * UTC timestamps use Y-m-d H:i:s.u; from inclusive, until exclusive.
     * Cursor binds to target and filters, but does not authorize access to them.
     */
    public function forUser(int $userId, int $limit = 25, array $filters = [], ?array $cursor = null): array
    {
        if (! UserAudit::validUserId($userId) || $limit < 1 || $limit > 100
            || array_diff(array_keys($filters), ['action', 'actor_user_id', 'from', 'until']) !== []) {
            throw new InvalidArgumentException('Invalid user audit scope or filter.');
        }
        $builder = $this->db->table(UserAudit::TABLE)->select(
            'id, user_id, username, aksi, keterangan, sebelum, sesudah, versi, ubah_userid, ubah_username, created_at',
        )->where('user_id', $userId);
        foreach ($filters as $key => $value) {
            match ($key) {
                'action' => in_array($value, [UserAudit::GROUP_CHANGED, UserAudit::PERMISSION_CHANGED, UserAudit::GRANTS_CHANGED], true)
                    ? $builder->where('aksi', $value) : throw new InvalidArgumentException('Invalid audit action.'),
                'actor_user_id' => UserAudit::validUserId($value) ? $builder->where('ubah_userid', $value) : throw new InvalidArgumentException('Invalid audit actor.'),
                'from' => $builder->where('created_at >=', self::time($value)),
                'until' => $builder->where('created_at <', self::time($value)),
            };
        }
        if (isset($filters['from'], $filters['until']) && $filters['from'] >= $filters['until']) {
            throw new InvalidArgumentException('Invalid audit time range.');
        }
        return $this->page($builder, $limit, [$userId], $filters, $cursor);
    }

    /** Caller supplies an authorized, canonical scope: 'all' or a nonempty list of IDs. */
    public function history(string $kind, array|string $targets, array $filters, ?array $cursor): array
    {
        if (! in_array($kind, ['user', 'profile'], true) || ($targets !== 'all' && (! is_array($targets) || $targets === []))
            || ($kind === 'profile' && (! is_array($targets) || count($targets) !== 1))) {
            throw new InvalidArgumentException('Invalid history scope.');
        }
        $builder = $this->db->table($kind === 'user' ? UserAudit::TABLE : 'log_profil')
            ->select('id, user_id, username, aksi, ubah_userid, ubah_username, created_at')
            ->select($kind === 'user' ? 'versi, sebelum, sesudah' : 'keterangan');
        if ($targets !== 'all') {
            $builder->whereIn('user_id', $targets);
        }
        foreach ($filters as $key => $value) {
            match ($key) {
                'target' => $builder->where('user_id', $value),
                'action' => $builder->where('aksi', $value),
                'from' => $builder->where('created_at >=', self::time($value)),
                'until' => $builder->where('created_at <', self::time($value)),
                default => throw new InvalidArgumentException('Invalid history filter.'),
            };
        }

        return $this->page($builder, 25, [$kind, $targets], $filters, $cursor);
    }

    private function page(\CodeIgniter\Database\BaseBuilder $builder, int $limit, array $binding, array $filters, ?array $cursor): array
    {
        ksort($filters);
        $scope = hash('sha256', json_encode([...$binding, $filters], JSON_THROW_ON_ERROR));
        if ($cursor !== null) {
            $id = $cursor['id'] ?? null;
            if (count($cursor) !== 3 || ($cursor['scope'] ?? null) !== $scope || ! is_string($id)
                || ! preg_match('/\A[1-9][0-9]{0,19}\z/', $id)
                || (strlen($id) === 20 && strcmp($id, '18446744073709551615') > 0)) {
                throw new InvalidArgumentException('Invalid audit cursor.');
            }
            $time = self::time($cursor['created_at'] ?? null);
            // Avoid string-to-double comparison for BIGINT UNSIGNED values above PHP_INT_MAX.
            $builder->groupStart()->where('created_at <', $time)->orGroupStart()->where('created_at', $time)
                ->where('id < CAST(' . $id . ' AS UNSIGNED)', null, false)->groupEnd()->groupEnd();
        }
        $result = $builder->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->limit($limit + 1)->get();
        if ($result === false) {
            throw new RuntimeException('History query failed.');
        }
        $rows = $result->getResultArray();
        $next = null;
        if (count($rows) > $limit) {
            array_pop($rows);
            $last = end($rows);
            $next = ['scope' => $scope, 'created_at' => $last['created_at'], 'id' => (string) $last['id']];
        }

        return ['items' => $rows, 'next' => $next];
    }

    private static function time(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\.[0-9]{6}\z/', $value)) {
            throw new InvalidArgumentException('Invalid UTC audit time.');
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s.u', $value, new DateTimeZone('UTC'));
        if ($parsed === false || $parsed->format('Y-m-d H:i:s.u') !== $value) {
            throw new InvalidArgumentException('Invalid UTC audit time.');
        }

        return $value;
    }
}