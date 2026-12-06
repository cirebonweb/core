<?php

namespace Cirebonweb\Controllers;

use App\Controllers\BaseController;
use Cirebonweb\Libraries\AuthSesiLibrari;
use Cirebonweb\Libraries\CrbAksesResolver;
use Cirebonweb\Libraries\UserAudit;
use Cirebonweb\Models\UserModel;
use Cirebonweb\Models\UserProfilModel;
use Cirebonweb\Models\AuthSesiModel;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\GroupModel;
use CodeIgniter\Shield\Models\UserModel as ShieldUserModel;
use RuntimeException;

class Profil extends BaseController
{
    /**
     * @var \Cirebonweb\Models\UserModel $userModel
     */
    protected $userModel;

    /**
     * @var \Cirebonweb\Models\UserProfilModel $userProfilModel
     */
    protected $userProfilModel;

    /**
     * @var \Cirebonweb\Models\AuthSesiModel $authSesiModel
     */
    protected $authSesiModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->userProfilModel = new UserProfilModel();
        $this->authSesiModel = new AuthSesiModel();
    }

    public function index()
    {
        $encrypter = service('encrypter');
        $encoded   = $this->request->getGet('id');
        $userId    = null;

        if ($encoded) {
            try {
                $decoded = base64_decode($encoded, true);
                $decrypted = $decoded === false ? null : $encrypter->decrypt($decoded);
                $userId = is_numeric($decrypted) ? (int) $decrypted : null;
            } catch (\Throwable $e) {
                log_message('error', 'Profil::index decrypt id gagal: ' . $e->getMessage());
                $userId = null;
            }
        }

        if (! $userId) {
            $userId = auth()->id();
        }

        if ($userId && ! $this->canManageProfile((int) $userId, 'lihat')) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $user = $userId ? $this->userModel->getProfil($userId) : null;

        if (! $user || ! $user->id_profil) {
            return redirect()->to('/')->with('error', 'Id user profil tidak ditemukan.');
        }

        $foto = is_null($user->foto) ? 'crb-profil.png' : $user->foto;

        if ((int) auth()->id() === (int) $userId) {
            $tabPane = 'tab-pane fade';
        } else {
            $tabPane = 'tab-pane fade show active';
        }

        $data = [
            'url'       => 'profil',
            'pageTitle' => 'Profil',
            'navigasi'  => '',
            'userId'    => $userId,
            'user'      => $user,
            'foto'      => $foto,
            'tabPane'   => $tabPane,
            'canEditProfile' => \Cirebonweb\Libraries\UserAudit::allowsUncoveredWriter() && $this->canManageProfile((int) $userId),
        ];

        // Hook APP: tambahkan data lain untuk halaman profil.
        $data = array_merge($data, $this->profilData($user, $userId));
        $data['canEditProfileInfo'] = UserAudit::allowsUncoveredWriter()
            ? $this->canManageProfile((int) $userId)
            : $this->canEditAuditedInfo((int) $userId);

        // Hook APP: halaman view lain milik project (mis. 'profil_custom').
        return view($this->profilView(), $data);
    }

    /**
     * Hook APP: data tambahan untuk halaman profil.
     * Override di App\Controllers\Profil untuk mengirim variabel view baru.
     *
     * @param object   $user   Baris hasil UserModel::getProfil()
     * @param int|null $userId Id user yang sedang dilihat
     * @return array
     */
    protected function profilData($user, $userId): array
    {
        return [];
    }

    /**
     * Hook APP: nama view halaman profil.
     * Override bila project memakai view sendiri, mis. return 'profil_custom'.
     */
    protected function profilView(): string
    {
        return 'profil';
    }

    private function canManageProfile(int $userId, string $level = 'kelola'): bool
    {
        $authenticatedUserId = auth()->id();

        if ($authenticatedUserId === null) {
            return false;
        }

        if (crb_access_version() === 1) {
            return (int) $authenticatedUserId === $userId || aksesModul('vendor.user-list');
        }

        return crb_access_actor() !== null && aksesModul('profil', $level)
            && ((int) $authenticatedUserId === $userId || aksesModul('profil.lintas', $level));
    }

    private function profileBelongsToUser(int $userId, int $profileId): bool
    {
        return $this->userProfilModel
            ->where('user_id', $userId)
            ->find($profileId) !== null;
    }

    public function getPerangkat()
    {
        $userId = auth()->id();
        $appTimezone = config('App')->appTimezone;
        $sesiExpire = config('Session')->expiration;
        $sesi = $this->authSesiModel->getProfil($userId, 8, $sesiExpire);
        $sesiId = session_name() . ':' . session_id();

        foreach ($sesi as &$s) {
            $s->ip_publik = ($s->ip_address === '::1') ? '127.0.0.1' : $s->ip_address;

            if ($s->perangkat === 'Robot') {
                $s->device = 'bi-robot mr-2';
            } elseif ($s->perangkat === 'Tablet') {
                $s->device = 'bi-tablet mb-1';
            } elseif ($s->perangkat === 'Mobile') {
                $s->device = 'bi-phone ml-n2 mb-1';
            } else {
                $s->device = 'bi-laptop mr-2';
            }

            $s->remember = is_null($s->remember_id) ? 'bi-toggle-off' : 'bi-toggle-on';
            $lastActivity = (int) $s->timestamp_unix;
            $timeAgo = Time::createFromTimestamp($lastActivity, $appTimezone)->humanize();
            $timeAgo = str_replace('"', '', $timeAgo);
            $s->created_at = $s->created_at
                ? Time::parse($s->created_at, $appTimezone)->format('d M Y H:i')
                : 'Tidak diketahui';

            if ($s->id === $sesiId) {
                $s->warna = 'text-success';
                $s->ikon = 'bi-caret-right-fill';
                $s->status = '<span class="lencana bg-success">Perangkat aktif</span>';
            } else {
                $s->warna = 'text-secondary';
                $s->ikon = 'bi-caret-right';
                $s->status = '<span class="lencana bg-secondary">Aktif ' . $timeAgo . '</span>';
            }
        }

        $data = [
            'sessions' => $sesi, // Data perangkat untuk halaman saat ini
            'pager'    => $this->authSesiModel->pager->links('default', 'bs4_full'), // HTML untuk link paginasi
            'total'    => $this->authSesiModel->pager->getTotal() // Total semua perangkat (untuk logika tombol)
        ];

        return $this->response->setJSON($data);
    }

    public function logoutPerangkat()
    {
        $actor = crb_access_actor();
        if ($actor === null) {
            return $this->response->setJSON(['success'  => false, 'messages' => 'Hanya pemilik ID yang dapat merubah data.']);
        }

        try {
            (new AuthSesiLibrari())->logoutPerangkatLain((int) $actor->id);
            $response = ['success'  => true, 'messages' => 'Berhasil logout dari perangkat lain.'];
        } catch (\Throwable $th) {
            log_message('error', 'logoutPerangkatLain: ' . $th->getMessage());
            $response = ['success'  => false, 'messages' => 'Gagal logout dari perangkat lain.'];
        }
        return $this->response->setJSON($response);
    }

    public function updateFoto()
    {
        if (! \Cirebonweb\Libraries\UserAudit::allowsUncoveredWriter()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'messages' => 'Forbidden']);
        }
        $idUser   = filter_var($this->request->getPost('id_user'), FILTER_VALIDATE_INT);
        $idProfil = filter_var($this->request->getPost('id_profil'), FILTER_VALIDATE_INT);

        if (! is_int($idUser) || $idUser < 1 || ! is_int($idProfil) || $idProfil < 1) {
            return redirect()->back()->with('error', 'ID profil tidak valid.');
        }

        if (! $this->canManageProfile($idUser)) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        if (! $this->profileBelongsToUser($idUser, $idProfil)) {
            return $this->response->setStatusCode(404)->setBody('Profil tidak ditemukan.');
        }

        $file = $this->request->getFile('foto_profil');

        // Validasi file
        if (!$this->validate([
            'foto_profil' => [
                'label' => 'File gambar',
                'rules' => 'uploaded[foto_profil]|is_image[foto_profil]|mime_in[foto_profil,image/jpg,image/jpeg,image/png]|max_size[foto_profil,2048]',
                'errors' => [
                    'uploaded' => 'Silakan pilih file gambar untuk diunggah.',
                    'is_image' => 'File yang diunggah bukan gambar yang valid.',
                    'mime_in'  => 'Format gambar harus .jpg, .jpeg atau .png',
                    'max_size' => 'Ukuran gambar maksimal 2 MB.'
                ]
            ],
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $lokasi = FCPATH . 'upload/profil/';
        if (!is_dir($lokasi)) {
            mkdir($lokasi, 0755, true);
        }

        $ext       = $file->getExtension();
        $fileBaru  = 'foto-profil_' . $idProfil . '_' . time() . '.' . $ext;
        $filePath  = $lokasi . $fileBaru;
        $fileLama  = $this->userProfilModel->getFoto($idProfil) ?? null;

        $this->db->transBegin();

        try {
            // 1. Pindahkan file baru dulu
            if (! $file->move($lokasi, $fileBaru, true)) {
                throw new \RuntimeException("Gagal memindahkan file ke {$filePath}");
            }

            // 2. Update database
            $sukses = $this->userProfilModel->update($idProfil, ['foto' => $fileBaru]);
            if (! $sukses) {
                throw new \RuntimeException('Gagal update data profil ke database.');
            }

            // 3. Cek status update db
            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }

            // 4. Commit transaksi
            $this->db->transCommit();

            // 5. Setelah commit berhasil, baru hapus foto lama (jika ada)
            if ($fileLama && file_exists($lokasi . $fileLama)) {
                unlink($lokasi . $fileLama);
            }

            session()->setFlashdata('sukses', lang("App.update-success"));
        } catch (\Throwable $e) {
            $this->db->transRollback();

            // Hapus file baru yang sudah ter-upload
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            log_message('error', 'Gagal update foto profil: ' . $e->getMessage());
            session()->setFlashdata('error', lang("App.update-error"));
        }

        return redirect()->back();
    }

    public function updateAkun()
    {
        if (! \Cirebonweb\Libraries\UserAudit::allowsUncoveredWriter()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'messages' => 'Forbidden']);
        }
        $response = [];
        $idUser   = filter_var($this->request->getPost('id_user'), FILTER_VALIDATE_INT);

        if (! is_int($idUser) || $idUser < 1) {
            return $this->response->setStatusCode(400)->setJSON([
                'success'  => false,
                'messages' => 'ID user tidak valid.',
            ]);
        }

        // Cross-account credential changes need the target/actor hardening of HA-03.
        if (! $this->canManageProfile($idUser) || (crb_access_version() !== 1 && (int) auth()->id() !== $idUser)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success'  => false,
                'messages' => 'Anda tidak memiliki akses untuk mengubah profil ini.',
            ]);
        }

        $users    = auth()->getProvider();
        $user     = $users->findById($idUser);

        if (!$user) {
            return $this->response->setJSON(['success'  => false, 'messages' => 'ID User tidak ditemukan.']);
        }

        $userData = [
            'username' => $this->request->getPost('username'),
            'email' => trim($this->request->getPost('email'))
        ];

        if ($this->request->getPost('password')) {
            $userData['password'] = $this->request->getPost('password');
        }

        $rules = [
            'username' => ['label' => 'Nama User', 'rules' => 'required|min_length[3]|max_length[30]|is_unique[users.username,id,' . $idUser . ']'],
            'email' => ['label' => 'Alamat Email', 'rules' => 'required|max_length[50]|valid_email|is_unique[auth_identities.secret,user_id,' . $idUser . ']'],
            'password' => ['label' => 'Password', 'rules' => 'permit_empty|min_length[8]|max_byte[72]|strong_password[]'],
            'password_confirm' => ['label' => 'Konfirmasi Password', 'rules' => 'matches[password]'],
        ];

        $data = $this->request->getPost(array_keys($rules));

        if (! $this->validateData($data, $rules)) {
            return $this->response->setJSON(['success'  => false, 'messages' => $this->validation->getErrors()]);
        }

        try {
            $user->fill($userData);

            if ($users->save($user)) {
                $response = ['success'  => true, 'messages' => lang("App.update-success")];
            } else {
                $response = ['success'  => false, 'messages' => lang("App.update-error")];
            }

            return $this->response->setJSON($response);
        } catch (\Exception $e) {
            log_message('error', 'Gagal simpan profil/update-akun: ' . $e->getMessage());
            return $this->response->setJSON(['success'  => false, 'messages' => 'Terjadi kesalahan saat merubah data user.']);
        }
    }

    public function updateInfo()
    {
        if (UserAudit::allowsAuditedProfileInfo()) {
            return $this->updateAuditedInfo();
        }
        if (! UserAudit::allowsUncoveredWriter()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'messages' => 'Forbidden']);
        }
        $response = [];
        $idUser   = filter_var($this->request->getPost('user_id'), FILTER_VALIDATE_INT);
        $idProfil = filter_var($this->request->getPost('profil_id'), FILTER_VALIDATE_INT);

        if (! is_int($idUser) || $idUser < 1 || ! is_int($idProfil) || $idProfil < 1) {
            return $this->response->setStatusCode(400)->setJSON([
                'success'  => false,
                'messages' => 'ID user profil tidak valid.',
            ]);
        }

        if (! $this->canManageProfile($idUser)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success'  => false,
                'messages' => 'Anda tidak memiliki akses untuk mengubah profil ini.',
            ]);
        }

        if (! $this->profileBelongsToUser($idUser, $idProfil)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success'  => false,
                'messages' => 'Profil tidak ditemukan.',
            ]);
        }

        $data = [
            'user_id'    => $idUser,
            'perusahaan' => $this->request->getPost('perusahaan'),
            'whatsapp'   => trim($this->request->getPost('whatsapp')),
            'telegram'   => trim($this->request->getPost('telegram')),
            'alamat'     => $this->request->getPost('alamat')
        ];

        // Aturan validasi dari model (properti publik $validationRules).
        $validasi = $this->userProfilModel->getValidationRules();

        // Hook APP: kolom tambahan milik project, mis. ['kota' => 'permit_empty|max_length[50]'].
        $validasi = array_merge($validasi, $this->infoValidationRules());

        // Ambil semua field yang divalidasi (termasuk field tambahan APP).
        $data = $this->request->getPost(array_keys($validasi));

        if (! $this->validateData($data, $validasi)) {
            return $this->response->setJSON(['success'  => false, 'messages' => $this->validation->getErrors()]);
        }

        try {
            if ($this->userProfilModel->update($idProfil, $data)) {
                $response = ['success'  => true, 'messages' => lang("App.update-success")];
            } else {
                $response = ['success'  => false, 'messages' => lang("App.update-error")];
            }

            return $this->response->setJSON($response);
        } catch (\Exception $e) {
            log_message('error', 'Gagal simpan profil/update-info: ' . $e->getMessage());
            return $this->response->setJSON(['success'  => false, 'messages' => 'Terjadi kesalahan saat merubah data.']);
        }
    }

    private function canEditAuditedInfo(int $userId): bool
    {
        $actor = crb_access_actor();

        return static::class === self::class && UserAudit::allowsAuditedProfileInfo()
            && $actor !== null && (int) $actor->id === $userId && aksesModul('profil', 'kelola');
    }

    private function updateAuditedInfo()
    {
        $reply = fn (int $status, string $message) => $this->response->setStatusCode($status)
            ->setJSON(['success' => $status === 200, 'messages' => $message]);
        $actorId = crb_access_actor()?->id;
        if (! UserAudit::validUserId($actorId) || ! $this->canEditAuditedInfo((int) $actorId)) {
            return $reply(403, 'Forbidden');
        }
        $post = $this->request->getPost();
        $profileId = $post['profil_id'] ?? null;
        $claimedUser = $post['user_id'] ?? null;
        $fields = UserAudit::PROFILE_INFO_LABELS;
        if (! $this->request->is('post') || ! UserAudit::validUserId($profileId)
            || ! UserAudit::validUserId($claimedUser)
            || array_diff_key($post, $fields + ['profil_id' => true, 'user_id' => true, csrf_token() => true]) !== []
            || $this->request->getFiles() !== []) {
            return $reply(400, 'Data profil tidak valid.');
        }
        if ((int) $claimedUser !== (int) $actorId) {
            return $reply(403, 'Forbidden');
        }
        $data = [];
        foreach (array_intersect_key($post, $fields) as $field => $value) {
            if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                return $reply(400, 'Data profil tidak valid.');
            }
            $value = trim($value);
            if (in_array($field, ['whatsapp', 'telegram'], true) && $value !== '' && ! ctype_digit($value)) {
                return $reply(400, 'Nomor profil tidak valid.');
            }
            $data[$field] = $value === '' ? null : $value;
        }
        if (! $this->validateData($data, array_intersect_key($this->userProfilModel->getValidationRules(), $data))) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'messages' => $this->validation->getErrors()]);
        }

        $db = db_connect();
        $begun = false;
        try {
            $provider = auth()->getProvider();
            $tables = config('Auth')->tables;
            $groups = model(GroupModel::class);
            if ($provider::class !== ShieldUserModel::class || $provider->db !== $db || $provider->table !== $tables['users']
                || $groups::class !== GroupModel::class || $groups->db !== $db || $groups->table !== $tables['groups_users']
                || $this->userProfilModel::class !== UserProfilModel::class || $this->userProfilModel->db !== $db
                || $this->userProfilModel->table !== 'user_profil' || $db->DBDriver !== 'MySQLi'
                || $db->transDepth !== 0 || ! $db->transStatus() || ! $db->transBegin()) {
                throw new RuntimeException('Unsupported profile writer storage.');
            }
            $begun = true;
            $audit = new UserAudit($db);
            $audit->assertTransactionalTable($tables['users'], ['id', 'active', 'username']);
            $audit->assertTransactionalTable($tables['groups_users'], ['user_id', 'group']);
            $audit->assertTransactionalTable('user_profil', ['id', 'user_id', 'updated_at', ...array_keys($fields)]);
            $users = $db->protectIdentifiers($tables['users'], true);
            $locked = $db->query("SELECT id FROM {$users} WHERE id = ? FOR UPDATE", [$actorId]);
            if ($locked === false || $locked->getRowArray() === null) {
                throw new RuntimeException('Profile actor lock failed.');
            }
            $actor = $provider->findById((int) $actorId);
            $config = config('CrbAkses');
            $level = $actor instanceof User && $actor::class === User::class && $actor->active === true
                && ! $actor->isBanned() && $actor->isActivated()
                ? (new CrbAksesResolver())->resolve(get_object_vars($config), 'profil',
                    static fn () => setting('AuthGroups.groups'), static fn () => $actor->inGroup(...))
                : CrbAksesResolver::TIDAK_AKSES;
            if ($level < CrbAksesResolver::KELOLA) {
                return $reply(403, 'Forbidden');
            }
            $profiles = $db->protectIdentifiers('user_profil', true);
            $selectProfile = "SELECT perusahaan, whatsapp, telegram, alamat FROM {$profiles}"
                . ' WHERE id = ? AND user_id = ? FOR UPDATE';
            $row = $db->query($selectProfile, [$profileId, $actorId]);
            if ($row === false) {
                throw new RuntimeException('Profile row lock failed.');
            }
            $before = $row->getRowArray();
            if ($before === null) {
                return $reply(404, 'Profil tidak ditemukan.');
            }
            $changes = array_filter($data, static fn ($value, $field) => $value !== $before[$field]
                && ! ($value === null && $before[$field] === ''), ARRAY_FILTER_USE_BOTH);
            if ($changes !== []) {
                if (! $db->table('user_profil')->where('id', $profileId)->where('user_id', $actorId)
                    ->update($changes + ['updated_at' => Time::now()->toDateTimeString()]) || $db->affectedRows() !== 1) {
                    throw new RuntimeException('Profile update failed.');
                }
                // Verify every field, including untouched fields, before recording the event.
                $persisted = $db->query($selectProfile, [$profileId, $actorId]);
                if ($persisted === false || $persisted->getRowArray() !== array_replace($before, $changes)
                    || ! $db->transStatus()) {
                    throw new RuntimeException('Persisted profile info differs from expected values.');
                }
                $audit->appendOwnProfileInfoChange($actor, array_keys($changes));
            }
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Profile transaction commit failed.');
            }
            $begun = false;

            return $reply(200, lang('App.update-success'));
        } catch (\Throwable) {
            // Do not log SQL or submitted profile values.
            log_message('error', 'Audited profile info update failed.');

            return $reply(500, 'Terjadi kesalahan saat merubah data.');
        } finally {
            if ($begun && $db->transDepth === 1 && $db->transRollback()) {
                $db->resetTransStatus();
            }
        }
    }

    /**
     * Hook APP: aturan validasi tambahan untuk tab Info.
     * Override di App\Controllers\Profil, contoh:
     *   return ['kota' => ['label' => 'Kota', 'rules' => 'permit_empty|max_length[50]']];
     * Field harus terdaftar di $allowedFields model UserProfil milik APP.
     *
     * @return array
     */
    protected function infoValidationRules(): array
    {
        return [];
    }
}