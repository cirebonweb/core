<?php

namespace Cirebonweb\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Entities\User;
use Cirebonweb\Models\UserProfilModel;

/** Akun contoh lokal; jalankan secara eksplisit, bukan provisioning production. */
class UserSeeder extends Seeder
{
    public function run()
    {
        if (PHP_SAPI !== 'cli' || ! in_array(ENVIRONMENT, ['development', 'testing'], true)) {
            throw new \RuntimeException('Seeder akun contoh hanya untuk CLI development/testing.');
        }

        $password = env('seed.userPassword', '');
        if (! is_string($password) || strlen($password) < 8) {
            throw new \RuntimeException('Atur seed.userPassword pada konfigurasi lokal.');
        }

        $accounts = [
            'superadmin' => 'superadmin@mail.com',
            'admin' => 'admin@mail.com',
            'developer' => 'developer@mail.com',
            'user' => 'user@mail.com',
        ];

        $groups = setting('AuthGroups.groups');
        foreach (array_keys($accounts) as $group) {
            if (! isset($groups[$group])) {
                throw new \RuntimeException('Group Shield belum terdaftar: ' . $group);
            }
        }

        $users = auth()->getProvider();
        $profiles = new UserProfilModel($this->db);
        if ($this->db !== db_connect() || ! $this->db->transBegin()) {
            throw new \RuntimeException('Seeder memerlukan transaksi koneksi default.');
        }

        $committed = false;
        try {
            foreach ($accounts as $group => $email) {
                $existing = $users->findByCredentials(['email' => $email]);
                if ($existing !== null) {
                    if ($existing->getGroups() !== [$group] || ! $profiles->where('user_id', $existing->id)->first()) {
                        throw new \RuntimeException('Akun contoh sudah ada dengan group/profil berbeda: ' . $email);
                    }
                    continue; // Jangan ubah password atau grant akun existing.
                }

                if (! $users->save(new User([
                    'username' => $group,
                    'active'   => 1,
                    'email'    => $email,
                    'password' => $password,
                ]))) {
                    throw new \RuntimeException('Gagal membuat akun contoh: ' . $email);
                }

                $id = $users->getInsertID();
                $user = $users->findById($id);
                if ($user === null) {
                    throw new \RuntimeException('Akun contoh tidak ditemukan setelah insert.');
                }
                $user->syncGroups($group);
                $saved = $users->findById($id);
                if ($saved === null || $saved->getGroups() !== [$group] || ! $profiles->insert(['user_id' => $id])) {
                    throw new \RuntimeException('Gagal menyimpan group/profil akun contoh.');
                }
            }

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new \RuntimeException('Transaksi seeder gagal.');
            }
            $committed = true;
        } finally {
            if (! $committed) {
                $this->db->transRollback();
            }
        }
    }
}
