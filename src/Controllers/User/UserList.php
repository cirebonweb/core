<?php

namespace Cirebonweb\Controllers\User;

use App\Controllers\BaseController;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Database\BaseBuilder;
use Cirebonweb\Models\UserModel;
use Cirebonweb\Models\UserProfilModel;
use Cirebonweb\Controllers\Traits\CrudTrait;
use Cirebonweb\Libraries\AuthSesiLibrari;
use Cirebonweb\Libraries\UserGroupDelegation;
use Cirebonweb\Libraries\UserGrantTransaction;
use Cirebonweb\Libraries\UserAudit;
use Cirebonweb\Libraries\UserAccountAdministration;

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
        $legacy = crb_access_version() === 1;
        return view('Cirebonweb\user\user_list', [
            'navigasi'          => 'vendor &nbsp;',
            'groupOptions'      => $legacy ? $this->grupYangBolehDitetapkan() : [],
            'groupOptionLabels' => $legacy ? $this->opsiGrupYangBolehDitetapkan() : [],
            'canManageGroup'    => $legacy && $this->dapatKelolaGrup(),
            'accountCreateOptions' => $legacy ? [] : (new UserAccountAdministration())->options(crb_access_actor(), 'users.create'),
            'canEditAccounts' => ! $legacy && (new UserAccountAdministration())->options(crb_access_actor(), 'users.edit') !== [],
        ]);
    }

    public function getId(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (($res = $this->ajax()) !== null) {
            return $res;
        }

        $id = $this->request->getPost('id');
        if (crb_access_version() !== 1) {
            $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        }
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
        $legacy = crb_access_version() === 1;
        $legacyWrite = $legacy && UserAudit::allowsUncoveredWriter();
        $id = (int) $row->id;

        $accountAdmin = new UserAccountAdministration();
        $accountActor = ! $legacy && UserAccountAdministration::enabled() ? crb_access_actor() : null;
        $accountTarget = $accountActor !== null && $accountAdmin->options($accountActor, 'users.edit') !== []
            ? auth()->getProvider()->findById($id) : null;
        $canEditAccount = $accountAdmin->targetAllowed($accountActor, $accountTarget);
        $canChangeStatus = $accountAdmin->targetAllowed($accountActor, $accountTarget, true);
        $statusControl = ($legacyWrite && (int) auth()->id() !== $id) || $canChangeStatus
            ? ' onchange="updateStatus(this, ' . $id . ')"' : ' disabled';
        $statusDropdown = '<select aria-label="Status akun" class="form-select form-select-sm"' . $statusControl . '>';
        $statusDropdown .= '<option value="1"' . ($row->active ? ' selected' : '') . '>Aktif</option>';
        $statusDropdown .= '<option value="0"' . (!$row->active ? ' selected' : '') . '>Non Aktif</option>';
        $statusDropdown .= '</select>';

        $idUser = base64_encode($encrypter->encrypt($row->id));
        $aksi = '<div class="btn-group" role="group">';
        if ($legacyWrite) {
            $aksi .= '<button type="button" class="btn btn-sm btn-dark" onclick="simpan(' . $id . ')">edit</button>';
        } elseif (! $legacy && crb_access_action('vendor.user-list', 'kelola', 'users.edit')) {
            $target = auth()->getProvider()->findById($id);
            if ($target !== null && $this->delegatedOptions($target) !== []) {
                $aksi .= '<button type="button" class="btn btn-sm btn-dark" onclick="simpan(' . $id . ')">Ubah grup</button>';
            }
        }
        if ($canEditAccount) {
            $aksi .= '<button type="button" class="btn btn-sm btn-dark" onclick="adminAccount(' . $id . ')">Edit akun</button>';
        }
        if ($legacy || (aksesModul('profil', 'lihat') && ((int) auth()->id() === $id || aksesModul('profil.lintas', 'lihat')))) {
            $aksi .= '<a href="' . base_url('profil/?id=') . urlencode($idUser) . '" class="btn btn-sm btn-success" role="button">profil</a>';
        }
        $aksi .= '</div>';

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
        if (crb_access_version() === 2) {
            return $this->saveAccountV2(true);
        }
        if (! UserAudit::allowsUncoveredWriter() || crb_access_version() !== 1) {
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
        if (crb_access_version() === 2) {
            return $this->saveAccountV2(false);
        }
        if (! UserAudit::allowsUncoveredWriter() || crb_access_version() !== 1) {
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
        if (crb_access_version() === 2) {
            return $this->updateDelegatedGroups();
        }
        if (! UserAudit::allowsUncoveredWriter() || crb_access_version() !== 1) {
            return $this->json(false, 'Forbidden', null, 403);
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
        try {
            UserAudit::enabled();
        } catch (\RuntimeException) {
            return [];
        }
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

        try {
            $status = (new UserGrantTransaction())->run((int) auth()->id(), $id,
                function ($db, $tables, User $actor, User $target) use ($id, $groups, $state): int {
                    $policy = new UserGroupDelegation();
                    $options = $policy->options($actor);
                    if (! $policy->targetAllowed($actor, $target, $options) || ! $policy->groupList($groups, $options)) {
                        return 403;
                    }
                    $before = $target->getGroups();
                    if (! hash_equals($this->groupState($id, $before), $state)) {
                        return 409;
                    }
                    $audit = UserAudit::enabled() ? new UserAudit($db) : null;
                    $audit?->assertReady($tables['users']);
                    $expected = $groups;
                    sort($expected, SORT_STRING);
                    sort($before, SORT_STRING);
                    if ($before === $expected) {
                        return 200;
                    }
                    $target->syncGroups(...$groups);
                    $stored = array_column($db->table($tables['groups_users'])->select('group')->where('user_id', $id)
                        ->get()->getResultArray(), 'group');
                    sort($stored, SORT_STRING);
                    if (! $db->transStatus() || $stored !== $expected) {
                        throw new \RuntimeException('Group transaction could not be verified.');
                    }
                    $audit?->appendGroupChange($actor, $target, $before, $stored, setting('AuthGroups.groups'));

                    return 200;
                });
            if ($status !== 200) {
                return $this->json(false, $status === 409 ? 'Group sudah berubah; muat ulang data.' : 'Forbidden', null, $status);
            }
        } catch (\Throwable $error) {
            log_message('error', 'User List: group transaction failed ({type}:{line}).', ['type' => $error::class, 'line' => $error->getLine()]);

            return $this->json(false, 'Transaksi gagal', null, 500);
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
        if (crb_access_version() === 2) {
            return $this->changeStatusV2();
        }
        if (! UserAudit::allowsUncoveredWriter() || crb_access_version() !== 1) {
            return $this->json(false, 'Forbidden', null, 403);
        }
        if ($this->request->isAJAX()) {
            try {
                $iduser = filter_var($this->request->getPost('iduser'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $active = $this->request->getPost('active');

                if ($iduser === false || ! in_array($active, ['0', '1'], true)) {
                    return $this->response->setJSON(['success' => false, 'messages' => lang("App.invalid-data")]);
                }

                $actor = crb_access_actor();
                if ($actor === null || ($active === '0' && (int) $actor->id === $iduser)) {
                    return $this->json(false, 'Forbidden', null, 403);
                }
                $users = auth()->getProvider();
                if ($active === '0') {
                    (new AuthSesiLibrari())->logoutGlobal($iduser, static fn (User $user): bool =>
                        $users->update($user->id, ['status' => 'banned', 'active' => false]));
                } else {
                    $user = $users->findById($iduser);
                    if ($user === null || ! $users->update($iduser, ['status' => null, 'active' => true])) {
                        return $this->response->setJSON(['success' => false, 'messages' => lang("App.update-error")]);
                    }
                }
            } catch (\Throwable $e) {
                $controllerName = get_class($this) . '::' . __FUNCTION__;
                log_message('critical', $controllerName . ' ' . $e->getMessage() . ' on line ' . $e->getLine());
                return $this->response->setJSON(['success' => false, 'messages' => lang("App.update-error")]);
            }

            try {
                $cache = cache();
                if (! $cache->delete('statistik_user_list') && is_array($cache->getMetadata('statistik_user_list'))) {
                    log_message('error', 'User List: cache entry remains after status commit.');
                }
            } catch (\Throwable) {
                log_message('error', 'User List: cache invalidation failed after status commit.');
            }

            return $this->response->setJSON(['success' => true, 'messages' => lang("App.update-success")]);
        }

        return $this->response->setJSON(['success' => false, 'messages' => lang("App.update-error")]);
    }

    public function getAkun(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (($res = $this->ajax()) !== null) return $res;
        $id = filter_var($this->request->getPost('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $target = $id === false ? null : auth()->getProvider()->findById($id);
        if (! (new UserAccountAdministration())->targetAllowed(crb_access_actor(), $target)) {
            return $this->json(false, 'Forbidden', null, 403);
        }
        return $this->json(true, null, ['id' => (int) $target->id, 'username' => $target->username, 'email' => $target->email]);
    }

    private function saveAccountV2(bool $create): \CodeIgniter\HTTP\ResponseInterface
    {
        if (($res = $this->ajax()) !== null) return $res;
        $actor = crb_access_actor();
        $admin = new UserAccountAdministration();
        if ($admin->options($actor, $create ? 'users.create' : 'users.edit') === []) {
            return $this->json(false, 'Forbidden', null, 403);
        }
        $data = $this->request->getPost(['username', 'email', 'password', 'password_confirm']);
        foreach ($data as $value) {
            if ($value !== null && ! is_string($value)) {
                return $this->json(false, 'Data akun tidak valid.', null, 400);
            }
        }
        $rules = [
            'username' => 'required|min_length[3]|max_length[30]',
            'email' => 'required|valid_email|max_length[254]',
            'password' => ($create ? 'required' : 'permit_empty') . '|min_length[8]|max_byte[72]',
        ];
        $password = $data['password'] ?? '';
        if (! $this->validateData($data, $rules) || ($password !== '' && $password !== ($data['password_confirm'] ?? null))) {
            return $this->json(false, 'Data akun atau konfirmasi password tidak valid.', null, 422);
        }
        unset($data['password_confirm']);
        if ($password === '') unset($data['password']);
        try {
            if ($create) {
                $groups = $this->request->getPost('group');
                if (! is_array($groups)) return $this->json(false, 'Grup wajib dipilih.', null, 400);
                $id = $admin->create((int) $actor->id, $data, $groups);
            } else {
                $id = filter_var($this->request->getPost('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id === false || $this->request->getPost('group') !== null) {
                    return $this->json(false, 'Data akun tidak valid. Ubah grup melalui aksi terpisah.', null, 400);
                }
                $admin->change((int) $actor->id, $id, $data);
            }
        } catch (\DomainException) {
            return $this->json(false, 'Forbidden', null, 403);
        } catch (\CodeIgniter\Shield\Exceptions\ValidationException) {
            return $this->json(false, 'Data akun tidak dapat disimpan. Periksa nilai dan keunikan akun.', null, 422);
        } catch (\Throwable $error) {
            log_message('error', 'User List: account transaction failed ({type}:{line}).', ['type' => $error::class, 'line' => $error->getLine()]);
            return $this->json(false, 'Transaksi akun gagal.', null, 500);
        }
        return $this->accountSaved($id);
    }

    private function changeStatusV2(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (($res = $this->ajax()) !== null) return $res;
        $id = filter_var($this->request->getPost('iduser'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $active = $this->request->getPost('active');
        $actor = crb_access_actor();
        if ($id === false || ! in_array($active, ['0', '1'], true)) {
            return $this->json(false, 'Status akun tidak valid.', null, 400);
        }
        $admin = new UserAccountAdministration();
        if ($admin->options($actor, 'users.edit') === []) {
            return $this->json(false, 'Forbidden', null, 403);
        }
        try {
            $admin->change((int) $actor->id, $id, [], $active === '1');
        } catch (\DomainException) {
            return $this->json(false, 'Forbidden', null, 403);
        } catch (\Throwable $error) {
            log_message('error', 'User List: status transaction failed ({type}:{line}).', ['type' => $error::class, 'line' => $error->getLine()]);
            return $this->json(false, 'Transaksi status gagal.', null, 500);
        }
        return $this->accountSaved($id);
    }

    private function accountSaved(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        try {
            cache()->delete('statistik_user_list');
        } catch (\Throwable) {
            log_message('error', 'User List: cache invalidation failed after account commit.');
        }
        return $this->json(true, lang('App.update-success'), ['id' => $id]);
    }

    public function hapus()
    {
        return $this->json(false, lang("App.delete-disabled"));
    }
}
