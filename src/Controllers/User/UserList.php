<?php

namespace Cirebonweb\Controllers\User;

use App\Controllers\BaseController;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Database\BaseBuilder;
use Cirebonweb\Models\UserModel;
use Cirebonweb\Models\UserProfilModel;
use Cirebonweb\Controllers\Traits\CrudTrait;
use Cirebonweb\Libraries\UserGroupDelegation;
use Cirebonweb\Libraries\CrbAksesResolver;
use Cirebonweb\Libraries\UserAudit;
use CodeIgniter\Shield\Models\GroupModel;
use CodeIgniter\Shield\Models\PermissionModel;
use CodeIgniter\Shield\Models\UserIdentityModel;

class UserList extends BaseController
{
    use CrudTrait;
    protected UserProfilModel $userProfilModel;
    protected $searchable = ['a.username', 'b.secret'];
    protected $orderable  = [
        'a.id',
        'a.username',
        'b.secret',
        'group',
        'b.last_used_at',
        'a.active',
    ];
    protected $modelClass = UserModel::class;

    /**
     * @return list<string>
     */
    protected function grupTerdaftar(): array
    {
        $groups = config('AuthGroups')->groups ?? [];
        return is_array($groups) ? array_keys($groups) : [];
    }

    /**
     * @return list<string>
     */
    protected function grupYangBolehDitetapkan(): array
    {
        $actor = auth()->user();
        $registered = $this->grupTerdaftar();

        if ($actor !== null && $actor->inGroup('superadmin')) {
            return $registered;
        }

        if ($actor !== null && ($actor->inGroup('admin') || $actor->inGroup('developer'))) {
            return in_array('user', $registered, true) ? ['user'] : [];
        }

        return [];
    }

    /**
     * @return array<string, string> key => title
     */
    protected function opsiGrupYangBolehDitetapkan(): array
    {
        $groups  = config('AuthGroups')->groups ?? [];
        $options = [];
        foreach ($this->grupYangBolehDitetapkan() as $key) {
            $title = is_array($groups) ? ($groups[$key]['title'] ?? $key) : $key;
            $options[$key] = is_string($title) && trim($title) !== '' ? $title : $key;
        }

        return $options;
    }

    protected function dapatKelolaGrup(): bool
    {
        return $this->grupYangBolehDitetapkan() !== [];
    }

    /**
     * @param mixed $target
     * @return list<string>
     */
    protected function grupTargetSaatIni($target): array
    {
        $groups = $target->getGroups();
        if (! is_array($groups)) {
            return [];
        }

        return array_values(array_filter($groups, static fn($group) => is_string($group) && $group !== ''));
    }

    /**
     * @param mixed $target
     */
    protected function targetBolehDiubahGrup($target): bool
    {
        $actor = auth()->user();
        if ($actor === null) {
            return false;
        }

        if ($actor->inGroup('superadmin')) {
            return true;
        }

        if ($actor->inGroup('admin') || $actor->inGroup('developer')) {
            $currentGroups = $this->grupTargetSaatIni($target);
            return $currentGroups === [] || $currentGroups === ['user'];
        }

        return false;
    }

    /**
     * @param mixed $input
     * @return list<string>
     */
    protected function normalisasiGrupDiminta($input): array
    {
        if (is_string($input)) {
            $input = $input === '' ? [] : [$input];
        }

        if (! is_array($input)) {
            return [];
        }

        $groups = [];
        foreach ($input as $group) {
            if (! is_string($group) || $group === '') {
                continue;
            }
            if (! in_array($group, $groups, true)) {
                $groups[] = $group;
            }
        }

        return $groups;
    }

    /**
     * @param mixed $target
     * @param list<string> $groups
     */
    protected function validasiPerubahanGrup($target, array $groups): ?string
    {
        $allowed = $this->grupYangBolehDitetapkan();
        if ($allowed === []) {
            return 'Anda tidak berwenang mengubah hak akses.';
        }

        if ($groups === []) {
            return 'Hak akses wajib dipilih.';
        }

        foreach ($groups as $group) {
            if (! in_array($group, $this->grupTerdaftar(), true)) {
                return 'Group tidak terdaftar.';
            }

            if (! in_array($group, $allowed, true)) {
                return 'Group yang dipilih tidak diizinkan.';
            }
        }

        if (! $this->targetBolehDiubahGrup($target)) {
            return 'Akun dengan hak akses istimewa tidak dapat diubah.';
        }

        return null;
    }

    /**
     * @param mixed $target
     * @param list<string> $groups
     */
    protected function terapkanGrup($target, array $groups): void
    {
        $target->syncGroups(...$groups);
    }

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->userProfilModel = new UserProfilModel();
    }

    public function index()
    {
        return view('Cirebonweb\user\user_list', [
            'navigasi'          => 'vendor &nbsp;',
            'groupOptions'      => $this->grupYangBolehDitetapkan(),
            'groupOptionLabels' => $this->opsiGrupYangBolehDitetapkan(),
            'canManageGroup'    => $this->dapatKelolaGrup(),
        ]);
    }

    public function getId(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (($res = $this->ajax()) !== null) {
            return $res;
        }

        $id = $this->request->getPost('id');
        if (! $id || ! is_numeric($id)) {
            return $this->json(false, 'ID tidak valid', null, 400);
        }

        $users = auth()->getProvider();
        $target = $users->findById((int) $id);
        if (crb_access_version() !== 1) {
            $options = $target === null ? [] : $this->delegatedOptions($target);
            if ($options === []) {
                return $this->json(false, 'Forbidden', null, 403);
            }

            return $this->json(true, null, [
                'id' => (int) $target->id,
                'username' => $target->username,
                'groups' => $target->getGroups(),
                'group_state' => $this->groupState((int) $target->id, $target->getGroups()),
                'group_options' => $options,
                'can_edit_group' => true,
            ]);
        }

        $data = $this->crudModel()->getIdCustom($id);
        if (! $data) {
            return $this->json(false, 'Data tidak ditemukan', null, 404);
        }

        $allowed = $this->opsiGrupYangBolehDitetapkan();
        $groups  = $target !== null ? $this->grupTargetSaatIni($target) : array_values(array_filter(array_map('trim', explode(',', (string) ($data->group ?? '')))));
        $groupsConfig = config('AuthGroups')->groups ?? [];
        $labels  = array_map(static function (string $group) use ($groupsConfig): string {
            $title = is_array($groupsConfig) ? ($groupsConfig[$group]['title'] ?? $group) : $group;
            return is_string($title) && trim($title) !== '' ? $title : $group;
        }, $groups);

        $canEdit = $target !== null && $allowed !== [] && $this->targetBolehDiubahGrup($target);
        $displayOptions = $allowed;
        if (! $canEdit) {
            $displayOptions = [];
            foreach ($groups as $index => $group) {
                $displayOptions[$group] = $labels[$index] ?? $group;
            }
        }

        return $this->json(true, null, [
            'id' => $data->id, 'username' => $data->username, 'active' => $data->active,
            'secret' => $data->secret, // Legacy response key; email_password identity only.
            'group' => implode(', ', $labels), 'groups' => $groups,
            'group_options' => $displayOptions, 'can_edit_group' => $canEdit,
        ]);
    }

    protected function filterTabel(BaseBuilder $builder): BaseBuilder
    {
        $filterActive = $this->request->getPost('filter_active');
        if ($filterActive !== null && $filterActive !== '') {
            $builder->where('a.active', $filterActive);
        }

        return $builder;
    }

    protected function dataTabel(\stdClass $row): array
    {
        $encrypter = service('encrypter');

        $statusDropdown = '<select class="form-select form-select-sm" onchange="updateStatus(this, ' . $row->id . ')">';
        $statusDropdown .= '<option value="1"' . ($row->active ? ' selected' : '') . '>Aktif</option>';
        $statusDropdown .= '<option value="0"' . (!$row->active ? ' selected' : '') . '>Non Aktif</option>';
        $statusDropdown .= '</select>';

        $idUser = base64_encode($encrypter->encrypt($row->id));
        $aksi = '<div class="btn-group" role="group"><a class="btn btn-sm btn-dark" type="button" onclick="simpan(' . $row->id . ')">edit</a>';
        $aksi .= '<a href="' . base_url('profil/?id=') . urlencode($idUser) . '" class="btn btn-sm btn-success" role="button">profil</a></div>';
        if (crb_access_version() !== 1) {
            $statusDropdown = str_replace(' onchange="updateStatus(this, ' . $row->id . ')"', ' disabled', $statusDropdown);
            $target = crb_access_action('vendor.user-list', 'kelola', 'users.edit') ? auth()->getProvider()->findById((int) $row->id) : null;
            $aksi = $target !== null && $this->delegatedOptions($target) !== []
                ? '<button type="button" class="btn btn-sm btn-dark" onclick="simpan(' . (int) $row->id . ')">Ubah grup</button>'
                : '<button type="button" class="btn btn-sm btn-dark" disabled>edit</button>';
            if (aksesModul('profil', 'lihat') && ((int) auth()->id() === (int) $row->id || aksesModul('profil.lintas', 'lihat'))) {
                $aksi .= '<a href="' . base_url('profil/?id=') . urlencode($idUser) . '" class="btn btn-sm btn-success">profil</a>';
            }
        }

        $groupKeys   = array_values(array_filter(array_map('trim', explode(',', (string) ($row->group ?? '')))));
        $groupsConfig = config('AuthGroups')->groups ?? [];
        $groupLabels = array_map(static function (string $group) use ($groupsConfig): string {
            $title = is_array($groupsConfig) ? ($groupsConfig[$group]['title'] ?? $group) : $group;
            return is_string($title) && trim($title) !== '' ? $title : $group;
        }, $groupKeys);

        return [
            $row->id,
            esc($row->username),
            esc($row->secret),
            $statusDropdown,
            esc(implode(', ', $groupLabels)),
            $row->last_used_at,
            $row->created_at,
            $row->updated_at,
            $aksi,
            $row->active ? 'aktif' : 'non aktif'
        ];
    }

    public function simpan()
    {
        if (crb_access_version() !== 1) {
            return $this->json(false, 'Forbidden', null, 403);
        }
        if (($res = $this->ajax()) !== null) return $res;

        $users = auth()->getProvider();

        $data = $this->request->getPost([
            'username',
            'email',
            'password',
            'password_confirm',
        ]);

        $rules = [
            'username' => 'required|max_length[30]|min_length[3]|is_unique[users.username]',
            'email'    => 'required|valid_email|max_length[254]|is_unique[auth_identities.secret]',
            'password' => 'required|min_length[8]|max_byte[72]',
        ];

        if (! $this->validate($rules)) {
            $errors = implode(', ', $this->validator->getErrors());
            return $this->json(false, $errors);
        }

        $groupsDipilih = $this->normalisasiGrupDiminta($this->request->getPost('group'));
        $groupsBaru    = null;
        if ($groupsDipilih !== []) {
            $allowed    = $this->grupYangBolehDitetapkan();
            $registered = $this->grupTerdaftar();
            if ($allowed === []) {
                return $this->json(false, 'Anda tidak berwenang mengubah hak akses.');
            }
            foreach ($groupsDipilih as $groupDipilih) {
                if (! in_array($groupDipilih, $registered, true) || ! in_array($groupDipilih, $allowed, true)) {
                    return $this->json(false, 'Group yang dipilih tidak diizinkan.');
                }
            }
            $groupsBaru = $groupsDipilih;
        }

        $user = new \CodeIgniter\Shield\Entities\User($data);

        try {
            $this->db->transStart();

            if (! $users->save($user)) {
                $errors = $users->errors() ? implode(', ', $users->errors()) : lang('App.insert-error');
                $this->db->transRollback();
                return $this->json(false, $errors);
            }

            $id = $users->getInsertID();
            if (! $id) {
                $this->db->transRollback();
                return $this->json(false, 'Gagal mendapatkan ID user');
            }

            $user = $users->findById($id);

            if (! $this->userProfilModel->insert(['user_id' => $id])) {
                $errors = $this->userProfilModel->errors() ? implode(', ', $this->userProfilModel->errors()) : 'Gagal buat profil';
                $this->db->transRollback();
                return $this->json(false, $errors);
            }

            $defaultGroup  = config('AuthGroups')->defaultGroup ?? null;
            $groupsToApply = $groupsBaru ?? ((is_string($defaultGroup) && $defaultGroup !== '') ? [$defaultGroup] : []);
            if ($groupsToApply !== []) {
                $this->terapkanGrup($user, $groupsToApply);
            }

            $user->activate();

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return $this->json(false, 'Transaksi gagal');
            }

            cache()->delete('statistik_user_list');
            return $this->json(true, lang('App.insert-success'), ['id' => $id]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('critical', __METHOD__ . ': ' . $e->getMessage());
            return $this->json(false, 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    public function update()
    {
        if (crb_access_version() !== 1) {
            return $this->json(false, 'Forbidden', null, 403);
        }
        if (($res = $this->ajax()) !== null) return $res;

        $id = $this->request->getPost('id');
        if (! $id || ! is_numeric($id)) {
            return $this->json(false, 'ID user tidak ditemukan');
        }

        $users = auth()->getProvider();
        $user  = $users->findById((int) $id);
        if (! $user) {
            return $this->json(false, 'User tidak ditemukan');
        }

        $data = array_filter($this->request->getPost([
            'username',
            'email',
            'password',
        ]), static fn($value) => $value !== '' && $value !== null);

        $rules = [
            'username' => "required|is_unique[users.username,id,{$id}]",
            'email'    => "required|valid_email|is_unique[auth_identities.secret,user_id,{$id}]",
        ];

        $password = $this->request->getPost('password');
        if (is_string($password) && $password !== '') {
            $rules['password'] = 'min_length[8]|max_byte[72]';
        }

        if (! $this->validate($rules)) {
            $errors = implode(', ', $this->validator->getErrors());
            return $this->json(false, $errors);
        }

        $groupDipilih = $this->request->getPost('group');
        $groupsDipilih = $this->normalisasiGrupDiminta($groupDipilih);
        $ubahGrup      = $groupDipilih !== null && $groupDipilih !== '';
        if ($ubahGrup) {
            $errorGrup = $this->validasiPerubahanGrup($user, $groupsDipilih);
            if ($errorGrup !== null) {
                return $this->json(false, $errorGrup);
            }
        }

        $user->fill($data);

        try {
            $this->db->transStart();

            if (! $users->save($user)) {
                $errors = $users->errors() ? implode(', ', $users->errors()) : 'Gagal memperbarui user';
                $this->db->transRollback();
                return $this->json(false, $errors);
            }

            if ($ubahGrup) {
                $this->terapkanGrup($user, $groupsDipilih);
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return $this->json(false, 'Transaksi gagal');
            }

            cache()->delete('statistik_user_list');
            return $this->json(true, lang('App.update-success'));
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('critical', __METHOD__ . ': ' . $e->getMessage());
            return $this->json(false, 'Gagal memperbarui data: ' . $e->getMessage());
        }
    }

    public function updateGrup()
    {
        if (crb_access_version() !== 1) {
            return $this->updateDelegatedGroups();
        }
        if (($res = $this->ajax()) !== null) return $res;

        $id     = $this->request->getPost('id') ?? $this->request->getPost('iduser');
        $groups = $this->normalisasiGrupDiminta($this->request->getPost('group'));

        if (! $id || ! is_numeric($id) || $groups === []) {
            return $this->json(false, lang('App.invalid-data'), null, 400);
        }

        $users  = auth()->getProvider();
        $target = $users->findById((int) $id);
        if (! $target) {
            return $this->json(false, 'User tidak ditemukan', null, 404);
        }

        $errorGrup = $this->validasiPerubahanGrup($target, $groups);
        if ($errorGrup !== null) {
            return $this->json(false, $errorGrup);
        }

        try {
            $this->terapkanGrup($target, $groups);
            cache()->delete('statistik_user_list');
            return $this->json(true, lang('App.update-success'));
        } catch (\Throwable $e) {
            log_message('critical', __METHOD__ . ': ' . $e->getMessage());
            return $this->json(false, 'Gagal memperbarui hak akses: ' . $e->getMessage());
        }
    }

    private function delegatedOptions(User $target): array
    {
        $actor = crb_access_actor();
        if ($actor === null || ! crb_access_action('vendor.user-list', 'kelola', 'users.edit')) {
            return [];
        }

        $policy = new UserGroupDelegation();
        $options = $policy->options($actor);

        return $policy->targetAllowed($actor, $target, $options) ? $options : [];
    }

    private function groupState(int $id, array $groups): string
    {
        sort($groups, SORT_STRING);

        return hash('sha256', json_encode([$id, $groups], JSON_THROW_ON_ERROR));
    }

    private function updateDelegatedGroups(): \CodeIgniter\HTTP\ResponseInterface
    {
        $id = filter_var($this->request->getPost('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $groups = $this->request->getPost('group');
        $state = $this->request->getPost('group_state');
        if ($id === false || ! is_array($groups)
            || ! is_string($state) || ! preg_match('/\A[0-9a-f]{64}\z/', $state)
            || array_diff(array_keys($this->request->getPost()), ['id', 'group', 'group_state', csrf_token()]) !== []) {
            return $this->json(false, 'Data tidak valid', null, 400);
        }
        if (! crb_access_action('vendor.user-list', 'kelola', 'users.edit') || $this->db->DBDriver !== 'MySQLi') {
            return $this->json(false, 'Forbidden', null, 403);
        }

        // One lock order for all CORE v2 writers. Protected cohorts are never changed.
        $db = $this->db;
        if ($db !== db_connect() || $db->transDepth !== 0 || ! $db->transBegin()) {
            return $this->json(false, 'Transaksi gagal', null, 500);
        }
        $committed = false;
        try {
            $actorId = (int) auth()->id();
            $auth = config('Auth');
            $tables = $auth->tables;
            $provider = auth()->getProvider();
            foreach (['users' => $provider, 'groups_users' => model(GroupModel::class),
                'permissions_users' => model(PermissionModel::class), 'identities' => model(UserIdentityModel::class)] as $key => $model) {
                if ($model->db !== $db || $model->table !== $tables[$key]) {
                    throw new \RuntimeException('Shield must share the mutation connection and tables.');
                }
            }
            foreach (['users', 'groups_users', 'permissions_users', 'identities'] as $key) {
                if (! preg_match('/\A[A-Za-z0-9_]+\z/', $db->prefixTable($tables[$key]))) {
                    throw new \RuntimeException('Unsupported Shield table name.');
                }
            }
            // Locking reads must precede the first consistent read of user/grant state.
            $users = $db->protectIdentifiers($tables['users'], true);
            $locked = $db->query("SELECT id FROM {$users} WHERE id IN (?, ?) ORDER BY id FOR UPDATE", [$actorId, $id]);
            if ($locked === false) {
                throw new \RuntimeException('Could not lock user rows.');
            }
            if ($locked->getNumRows() !== 2) {
                return $this->json(false, 'Forbidden', null, 403);
            }
            foreach (['users', 'groups_users', 'permissions_users', 'identities'] as $key) {
                // Acquire a metadata lock before checking the engine (also protects against concurrent DDL).
                if (! $db->table($tables[$key])->select('id')->where('1 = 0', null, false)->get()) {
                    throw new \RuntimeException('Shield table unavailable.');
                }
                $engine = $db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                    [$db->prefixTable($tables[$key])])->getRowArray();
                if (strtolower($engine['ENGINE'] ?? '') !== 'innodb') {
                    throw new \RuntimeException('Transactional Shield tables required.');
                }
            }
            $actor = $provider->findById($actorId);
            $target = $provider->findById($id);
            $policy = new UserGroupDelegation();
            if ($actor === null || $target === null || $actor->active !== true || $actor->isBanned() || ! $actor->isActivated()
                || ! $actor->can('users.edit')) {
                return $this->json(false, 'Forbidden', null, 403);
            }
            $level = (new CrbAksesResolver())->resolve(get_object_vars(config('CrbAkses')), 'vendor.user-list',
                static fn () => setting('AuthGroups.groups'), static fn () => $actor->inGroup(...));
            if ($level < CrbAksesResolver::KELOLA) {
                return $this->json(false, 'Forbidden', null, 403);
            }
            $options = $policy->options($actor);
            if (! $policy->targetAllowed($actor, $target, $options) || ! $policy->groupList($groups, $options)) {
                return $this->json(false, 'Forbidden', null, 403);
            }
            $before = $target->getGroups();
            if (! hash_equals($this->groupState($id, $before), $state)) {
                return $this->json(false, 'Group sudah berubah; muat ulang data.', null, 409);
            }
            $audit = UserAudit::enabled() ? new UserAudit($db) : null;
            $audit?->assertReady($tables['users']);
            $expected = $groups;
            sort($expected, SORT_STRING);
            sort($before, SORT_STRING);
            if ($before === $expected) {
                return $this->json(true, lang('App.update-success'));
            }
            // Do not call the legacy override hook inside the audited v2 writer.
            $target->syncGroups(...$groups);
            $stored = array_column($db->table($tables['groups_users'])->select('group')->where('user_id', $id)
                ->get()->getResultArray(), 'group');
            sort($stored, SORT_STRING);
            if (! $db->transStatus() || $stored !== $expected) {
                throw new \RuntimeException('Group transaction could not be verified.');
            }
            $audit?->appendGroupChange($actor, $target, $before, $stored, setting('AuthGroups.groups'));
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new \RuntimeException('Group transaction could not be committed.');
            }
            $committed = true;
        } catch (\Throwable $error) {
            log_message('error', 'User List: group transaction failed ({type}:{line}).', ['type' => $error::class, 'line' => $error->getLine()]);

            return $this->json(false, 'Transaksi gagal', null, 500);
        } finally {
            if (! $committed) {
                $db->transRollback();
            }
        }

        try {
            cache()->delete('statistik_user_list');
        } catch (\Throwable) {
            log_message('error', 'User List: cache invalidation failed after group commit.');
        }

        return $this->json(true, lang('App.update-success'));
    }

    public function updateStatus()
    {
        if (crb_access_version() !== 1) {
            return $this->json(false, 'Forbidden', null, 403);
        }
        if ($this->request->isAJAX()) {
            try {
                $iduser = $this->request->getPost('iduser');
                $active = $this->request->getPost('active');

                if (!isset($active) || empty($iduser)) {
                    return $this->response->setJSON(['success' => false, 'messages' => lang("App.invalid-data")]);
                }

                $users = auth()->getProvider();
                $user = $users->findById($iduser);

                $user->fill([
                    'status' => $active ? null : 'banned',
                    'active' => $active
                ]);

                if ($users->save($user)) {
                    cache()->delete('statistik_user_list');
                    return $this->response->setJSON(['success' => true, 'messages' => lang("App.update-success")]);
                } else {
                    return $this->response->setJSON(['success' => false, 'messages' => lang("App.update-error")]);
                }
            } catch (\Throwable $e) {
                $controllerName = get_class($this) . '::' . __FUNCTION__;
                log_message('critical', $controllerName . ' ' . $e->getMessage() . ' on line ' . $e->getLine());
                return $this->response->setJSON(['success' => false, 'messages' => 'Critical: ' . $e->getMessage()]);
            }
        }

        return $this->response->setJSON(['success' => false, 'messages' => lang("App.update-error")]);
    }

    public function hapus()
    {
        return $this->json(false, lang("App.delete-disabled"));
    }
}
