<?php

declare(strict_types=1);

namespace Cirebonweb\Controllers\Log;

use App\Controllers\BaseController;
use Cirebonweb\Libraries\AuditHistory;
use Cirebonweb\Libraries\UserAudit;
use Cirebonweb\Models\UserLogRepository;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class History extends BaseController
{
    private const ACTIONS = [
        'user' => [UserAudit::GROUP_CHANGED => 'Perubahan grup', UserAudit::PERMISSION_CHANGED => 'Perubahan izin',
            UserAudit::GRANTS_CHANGED => 'Perubahan grup dan izin'],
        'profile' => [UserAudit::PROFILE_INFO_CHANGED => 'Perubahan info profil', UserAudit::PROFILE_PHOTO_CHANGED => 'Ganti foto profil'],
    ];

    public function users()
    {
        return $this->read('user');
    }

    public function profile()
    {
        return $this->read('profile');
    }

    private function read(string $kind)
    {
        $this->response->setHeader('Cache-Control', 'private, no-store')->setHeader('Vary', 'Accept');
        $json = $this->request->negotiate('media', ['text/html', 'application/json']) === 'application/json';
        $targets = AuditHistory::targets($kind);
        if ($targets === null) {
            return $this->failure(403, 'Akses riwayat ditolak.', $json);
        }

        try {
            $query = $this->request->getGet();
            $keys = ['action', 'from', 'through', 'cursor'];
            if ($kind === 'user') {
                $keys[] = 'target';
            }
            if (array_diff(array_keys($query), $keys) !== []) {
                throw new InvalidArgumentException('Unknown history filter.');
            }
            foreach ($query as $value) {
                if (! is_string($value) || strlen($value) > 512) {
                    throw new InvalidArgumentException('Invalid history filter.');
                }
            }
            $zone = new DateTimeZone(config('App')->appTimezone);
            $actions = self::ACTIONS[$kind];
            $filters = [];
            if (($query['target'] ?? '') !== '') {
                if (! UserAudit::validUserId($query['target'])) {
                    throw new InvalidArgumentException('Invalid target filter.');
                }
                $filters['target'] = (int) $query['target'];
            }
            if (($query['action'] ?? '') !== '') {
                if (! isset($actions[$query['action']])) {
                    throw new InvalidArgumentException('Invalid action filter.');
                }
                $filters['action'] = $query['action'];
            }
            foreach (['from' => 'from', 'through' => 'until'] as $input => $key) {
                if (($query[$input] ?? '') === '') {
                    continue;
                }
                $date = DateTimeImmutable::createFromFormat('!Y-m-d', $query[$input], $zone);
                if ($date === false || $date->format('Y-m-d') !== $query[$input]) {
                    throw new InvalidArgumentException('Invalid date filter.');
                }
                $filters[$key] = ($input === 'through' ? $date->modify('+1 day') : $date)
                    ->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
            }
            if (isset($filters['from'], $filters['until']) && $filters['from'] >= $filters['until']) {
                throw new InvalidArgumentException('Invalid date range.');
            }
            $key = session()->get('crb_history_cursor_key');
            if (! is_string($key)) {
                $key = bin2hex(random_bytes(32));
                session()->set('crb_history_cursor_key', $key);
            }
            $cursor = ($query['cursor'] ?? '') === '' ? null : self::decodeCursor($query['cursor'], $key);
            $result = (new UserLogRepository(db_connect()))->history($kind, $targets, $filters, $cursor);
            $items = array_map(static fn (array $row): array => [
                'target_id' => (string) $row['user_id'],
                'target' => self::snapshot($row['username']),
                'actor' => self::snapshot($row['ubah_username']),
                'action' => $actions[$row['aksi']] ?? 'Aksi tidak dikenal',
                'changes' => self::changes($kind, $row),
                'utc' => $row['created_at'],
            ], $result['items']);
            $next = null;
            if ($result['next'] !== null) {
                $encoded = rtrim(strtr(base64_encode(json_encode($result['next'], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
                $next = $encoded . '.' . hash_hmac('sha256', $encoded, $key);
            }
        } catch (InvalidArgumentException | \ValueError) {
            return $this->failure(400, 'Filter atau kursor riwayat tidak valid.', $json);
        } catch (\Throwable) {
            log_message('error', 'Audit history read failed.');

            return $this->failure(500, 'Riwayat tidak dapat dibaca.', $json);
        }

        if ($json) {
            return $this->response->setJSON(['items' => $items, 'next' => $next]);
        }
        unset($query['cursor']);

        return $this->response->setBody(view('Cirebonweb\\log\\history', [
            'pageTitle' => $kind === 'user' ? 'Riwayat Pengguna' : 'Riwayat Profil',
            'navigasi' => '', 'kind' => $kind, 'items' => $items, 'next' => $next,
            'query' => $query, 'actions' => $actions, 'timezone' => $zone->getName(),
        ]));
    }

    private function failure(int $status, string $message, bool $json)
    {
        $this->response->setStatusCode($status);

        return $json ? $this->response->setJSON(['error' => $message]) : $this->response->setBody($message);
    }

    private static function snapshot(?string $name): string
    {
        // These tables do not carry an authoritative system-actor marker. NULL is unknown.
        return $name === null || $name === '' ? 'Tidak diketahui' : $name;
    }

    private static function changes(string $kind, array $row): array
    {
        if ($kind === 'profile') {
            if ($row['aksi'] !== UserAudit::PROFILE_INFO_CHANGED || ! is_string($row['keterangan'])) {
                return [];
            }
            $labels = explode(', ', $row['keterangan']);
            $allowed = array_values(array_intersect(UserAudit::PROFILE_INFO_LABELS, $labels));

            return $labels === $allowed ? ['fields' => $allowed] : [];
        }
        if (! in_array($row['versi'], [1, '1'], true)) {
            return [];
        }
        $keys = match ($row['aksi']) {
            UserAudit::GROUP_CHANGED => ['groups'],
            UserAudit::PERMISSION_CHANGED => ['permissions'],
            UserAudit::GRANTS_CHANGED => ['groups', 'permissions'],
            default => [],
        };
        if ($keys === []) {
            return [];
        }
        $before = self::grantLists($row['sebelum'], $keys);
        $after = self::grantLists($row['sesudah'], $keys);
        if ($before === null || $after === null) {
            return [];
        }
        $changes = [];
        foreach ($keys as $key) {
            $added = array_values(array_diff($after[$key], $before[$key]));
            $removed = array_values(array_diff($before[$key], $after[$key]));
            if ($added === [] && $removed === []) {
                return []; // Each dimension named by the action must actually change.
            }
            $changes[$key] = ['added' => $added, 'removed' => $removed];
        }

        return $changes;
    }

    private static function grantLists(mixed $raw, array $keys): ?array
    {
        // Writer IDs and keys cannot contain colons. Checking the delimiter count also
        // rejects duplicate JSON keys (which json_decode would otherwise collapse).
        if (! is_string($raw) || strlen($raw) > (count($keys) === 1 ? 4096 : 8192)
            || substr_count($raw, ':') !== count($keys)) {
            return null;
        }
        $payload = json_decode($raw, false, 4);
        if (! $payload instanceof \stdClass || count(get_object_vars($payload)) !== count($keys)) {
            return null;
        }
        $lists = [];
        foreach ($keys as $key) {
            $list = $payload->{$key} ?? null;
            if (! is_array($list) || count($list) > 64) {
                return null;
            }
            foreach ($list as $id) {
                if (! is_string($id) || strlen($id) > 64 || ! preg_match('/\A[a-z0-9_-]+(?:\.[a-z0-9_-]+)*\z/', $id)) {
                    return null;
                }
            }
            if (count(array_unique($list)) !== count($list)) {
                return null;
            }
            sort($list, SORT_STRING);
            $lists[$key] = $list;
        }

        return $lists;
    }

    private static function decodeCursor(string $token, string $key): array
    {
        if (! preg_match('/\A([A-Za-z0-9_-]+)\.([a-f0-9]{64})\z/', $token, $parts)
            || ! hash_equals(hash_hmac('sha256', $parts[1], $key), $parts[2])) {
            throw new InvalidArgumentException('Invalid history cursor.');
        }
        $decoded = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/'), true), true);
        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Invalid history cursor payload.');
        }

        return $decoded;
    }
}