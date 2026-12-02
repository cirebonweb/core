<?php

declare(strict_types=1);

namespace Cirebonweb\Models;

use Cirebonweb\Libraries\UserAudit;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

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
            'id, user_id, actor_user_id, actor_type, action, created_at, payload_version, before_data, after_data',
        )->where('user_id', $userId);
        foreach ($filters as $key => $value) {
            match ($key) {
                'action' => in_array($value, [UserAudit::GROUP_CHANGED, UserAudit::PERMISSION_CHANGED, UserAudit::GRANTS_CHANGED], true)
                    ? $builder->where('action', $value) : throw new InvalidArgumentException('Invalid audit action.'),
                'actor_user_id' => UserAudit::validUserId($value) ? $builder->where('actor_user_id', $value) : throw new InvalidArgumentException('Invalid audit actor.'),
                'from' => $builder->where('created_at >=', self::time($value)),
                'until' => $builder->where('created_at <', self::time($value)),
            };
        }
        if (isset($filters['from'], $filters['until']) && $filters['from'] >= $filters['until']) {
            throw new InvalidArgumentException('Invalid audit time range.');
        }
        ksort($filters);
        $scope = hash('sha256', json_encode([$userId, $filters], JSON_THROW_ON_ERROR));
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
        $rows = $builder->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->limit($limit + 1)->get()->getResultArray();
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