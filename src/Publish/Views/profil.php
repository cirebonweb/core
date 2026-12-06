<?= $this->extend('layout/template') ?>
<?php $isPemilikProfil = auth()->id() !== null && (int) auth()->id() === (int) $userId; ?>
<?php $editDisabled = ($canEditProfile ?? true) ? '' : 'disabled'; ?>
<?php $infoDisabled = ($canEditProfileInfo ?? $canEditProfile ?? true) ? '' : 'disabled'; ?>
<?php $photoDisabled = ($canEditProfileFoto ?? $canEditProfile ?? true) ? '' : 'disabled'; ?>
<?php $accountDisabled = crb_access_version() !== 1 && ! $isPemilikProfil ? 'disabled' : $editDisabled; ?>

<?= $this->section('css') ?>
<?= $this->endSection() ?>

<?= $this->section('konten') ?>
<section class="content">
    <?php if ($isPemilikProfil && \Cirebonweb\Libraries\AuditHistory::targets('profile') !== null): ?>
        <p><a href="<?= esc(site_url('profil/riwayat'), 'attr') ?>">Riwayat Profil</a></p>
    <?php endif ?>
    <div class="container-fluid">
        <div class="row justify-content-md-center">

            <!-- Foto profile -->
            <div class="col-md-4 col-lg-3">
                <div class="card card-primary card-outline">
                    <div class="card-body box-profile">
                        <form class="form-upload-gambar" action="<?= base_url('profil/update-foto'); ?>" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" id="id_user" name="id_user" value="<?= $userId ?>">
                            <input type="hidden" id="id_profil" name="id_profil" value="<?= $user->id_profil ?>">

                            <div class="unggah" data-max-width="215" data-ukuran="2048">
                                <div class="loadingSpinner">⏳ <span class="ml-2">Memproses gambar...</span></div>

                                <div class="text-center">
                                    <img id="preview_foto_profil" class="img-fluid p-2 border border-primary rounded" src="<?= esc(base_url('upload/profil/') . rawurlencode($foto), 'attr') ?>" style="max-width: 215px;">
                                </div>

                                <h3 class="profile-username text-center"><?= $user->username ?></h3>
                                <p class="text-center mt-n1"><?= $user->email ?></p>

                                <ul class="list-group list-group-unbordered mb-3">
                                    <li class="list-group-item"><b>Tanggal Daftar</b> <a class="float-right"><?= date("d M Y → H:i:s", strtotime($user->created_at)) ?></a></li>
                                    <li class="list-group-item"><b>Terakhir Login</b> <a class="float-right"><?= date("d M Y → H:i:s", strtotime($user->last_used_at)) ?></a></li>
                                    <li class="list-group-item text-center"><b>Upload foto profil</b> <span class="ml-2" data-toggle="tooltip" data-placement="top" title="Dimensi foto ideal 215 x 215 px. Format foto: jpg, jpeg, png" style="font-size: 15px;"><i class="bi bi-question-circle"></i></span></li>
                                </ul>

                                <input type="file" class="form-control-file mt-2" id="foto_profil" name="foto_profil" accept=".jpg,.jpeg,.png" <?= $photoDisabled ?>>
                                <div id="info_foto_profil" class="info-kecil mt-2"><small>maksimal ukuran foto 2 MB.</small></div>

                                <div class="mt-2"><button type="submit" class="btn btn-sm btn-secondary btn-block" <?= $photoDisabled ?>>Update foto profil</button></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tab Konten -->
            <div class="col-md-8 col-lg-6">
                <div class="card">
                    <div class="card-header p-2">
                        <ul class="nav nav-pills">
                            <?php if ($isPemilikProfil): ?>
                                <li class="nav-item"><a class="nav-link active" href="#sesi" data-toggle="tab">Sesi</a></li>
                                <li class="nav-item"><a class="nav-link" href="#akun" data-toggle="tab">Akun</a></li>
                            <?php else: ?>
                                <li class="nav-item"><a class="nav-link active" href="#akun" data-toggle="tab">Akun</a></li>
                            <?php endif; ?>
                            <li class="nav-item"><a class="nav-link" href="#info" data-toggle="tab">Info</a></li>
                        </ul>
                    </div>

                    <div class="card-body">
                        <div class="tab-content">

                            <!-- sesi perangkat -->
                            <?php if ($isPemilikProfil): ?>
                                <div class="tab-pane active fade show" id="sesi">
                                    <div id="sesi-list-container"></div>
                                    <div id="sesi-pagination-container" class="mt-4 d-flex justify-content-center"></div>
                                    <div class="text-right mt-4">
                                        <form id="sesi-form">
                                            <button type="submit" id="btn-hapus-sesi" class="btn btn-dark" <?= $editDisabled ?>>
                                                <span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true" style="display: none;"></span>
                                                <span class="btn-text">Keluar dari perangkat lain</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- akun -->
                            <div class="<?= $tabPane ?>" id="akun">
                                <form id="akunForm" data-cek="true">
                                    <input type="hidden" id="id_user" name="id_user" value="<?= $userId ?>">
                                    <div class="row">

                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i class="bi bi-person-circle"></i></span>
                                                    </div>
                                                    <input type="text" class="form-control" id="username" name="username" value="<?= old('username', $user->username) ?>" required>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                                                    </div>
                                                    <input type="email" class="form-control" id="email" name="email" value="<?= old('email', $user->email) ?>" required>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span onclick="cekpwd()" class="input-group-text ikon" style="cursor:pointer"><i class="bi bi-eye-fill"></i></span>
                                                    </div>
                                                    <input type="password" id="password" name="password" class="form-control passwd" placeholder="Password">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" data-toggle="tooltip" data-placement="top" title="Kosongkan password jika tidak ada perubahan."><i class="bi bi-question-circle"></i></span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span onclick="cekpwd()" class="input-group-text ikon" style="cursor:pointer"><i class="bi bi-eye-fill"></i></span>
                                                    </div>
                                                    <input type="password" id="password_confirm" name="password_confirm" class="form-control passwd" placeholder="Ulangi Password">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" data-toggle="tooltip" data-placement="top" title="Kosongkan password jika tidak ada perubahan."><i class="bi bi-question-circle"></i></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <button type="submit" id="akunSubmit" class="btn btn-dark mr-1 float-right" <?= $accountDisabled ?>>Simpan</button>
                                        </div>

                                    </div>
                                </form>
                            </div><!-- /.tab-pane akun -->

                            <!-- info -->
                            <div class="tab-pane fade" id="info">
                                <form id="infoForm" data-cek="true">
                                    <input type="hidden" id="user_id" name="user_id" value="<?= $userId ?>">
                                    <input type="hidden" id="profil_id" name="profil_id" value="<?= $user->id_profil ?>">

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i class="bi bi-building-fill"></i></span>
                                                    </div>
                                                    <input type="text" class="form-control upper" id="perusahaan" name="perusahaan" placeholder="Perusahaan" value="<?= esc((string) old('perusahaan', $user->perusahaan, false), 'attr') ?>">
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i class="bi bi-whatsapp"></i></span>
                                                    </div>
                                                    <input type="text" class="form-control" id="whatsapp" name="whatsapp" placeholder="Whatsapp" value="<?= esc((string) old('whatsapp', $user->whatsapp, false), 'attr') ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i class="bi bi-telegram"></i></span>
                                                    </div>
                                                    <input type="text" class="form-control" id="telegram" name="telegram" placeholder="ID Telegram" value="<?= esc((string) old('telegram', $user->telegram, false), 'attr') ?>">
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i class="bi bi-house-fill"></i></span>
                                                    </div>
                                                    <input type="text" class="form-control upper" id="alamat" name="alamat" placeholder="Alamat" value="<?= esc((string) old('alamat', $user->alamat, false), 'attr') ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <button type="submit" id="infoSubmit" class="btn btn-dark mr-1 float-right" <?= $infoDisabled ?>>Simpan</button>
                                        </div>
                                    </div>
                                </form>
                            </div><!-- /.tab-pane info -->

                        </div><!-- /.tab-content -->
                    </div><!-- /.card-body -->
                </div>
            </div>

        </div>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('js') ?>

<script>
    let isPemilikProfil;
    <?php if ($isPemilikProfil): ?>
        const $urlGetPerangkat = "<?= base_url($url . '/get-perangkat') ?>";
        isPemilikProfil = true;
    <?php else: ?>
        isPemilikProfil = false;
    <?php endif; ?>
</script>

<script src="<?= versi('plugin/jquery/jquery.validate.min.js') ?>" defer></script>
<script src="<?= versi('plugin/jquery/jquery.validate_id.min.js') ?>" defer></script>
<script src="<?= versi('plugin/jquery/additional-methods.min.js') ?>" defer></script>
<script src="<?= versi('plugin/pica/pica.min.js') ?>" defer></script>
<script src="<?= versi('vendor/js/helper_form.min.js') ?>" defer></script>
<script src="<?= versi('vendor/js/helper_upload_single.min.js') ?>" defer></script>
<script src="<?= versi('vendor/js/page_profil.min.js') ?>" defer></script>
<?= $this->endSection() ?>