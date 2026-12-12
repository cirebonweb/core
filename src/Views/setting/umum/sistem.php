<form id="sistemForm" class="row" data-cek="true">
    <div class="col-md-4 mb-4">
        <label for="authRegistration" class="">Form Registrasi</label>
        <div class="input-group">
            <div class="input-group-prepend">
                <label class="input-group-text"><i class="bi bi-translate"></i></label>
            </div>
            <select id="authRegistration" name="authRegistration" class="form-control">
                <?php if (\Cirebonweb\Libraries\AuthAvailability::permitted('authRegistration')) : ?>
                    <?php $open = \Cirebonweb\Libraries\AuthAvailability::open('authRegistration'); ?>
                    <option value="true" <?= $open ? 'selected' : '' ?>>Buka</option>
                    <option value="false" <?= ! $open ? 'selected' : '' ?>>Tutup</option>
                <?php else : ?>
                    <option value="false">Tidak tersedia (kebijakan aplikasi)</option>
                <?php endif ?>
            </select>
        </div>
    </div>

    <div class="col-md-4 mb-4">
        <label for="authMagicLink" class="">Login Tanpa Sandi</label>
        <div class="input-group">
            <div class="input-group-prepend">
                <label class="input-group-text"><i class="bi bi-shield-plus"></i></label>
            </div>
            <select id="authMagicLink" name="authMagicLink" class="form-control">
                <?php if (\Cirebonweb\Libraries\AuthAvailability::permitted('authMagicLink')) : ?>
                    <?php $open = \Cirebonweb\Libraries\AuthAvailability::open('authMagicLink'); ?>
                    <option value="true" <?= $open ? 'selected' : '' ?>>Buka</option>
                    <option value="false" <?= ! $open ? 'selected' : '' ?>>Tutup</option>
                <?php else : ?>
                    <option value="false">Tidak tersedia (kebijakan aplikasi)</option>
                <?php endif ?>
            </select>
        </div>
    </div>

    <div class="col-md-4 mb-4">
        <label for="authRemembering" class="">Centang "Ingat Saya"</label>
        <div class="input-group">
            <div class="input-group-prepend">
                <label class="input-group-text"><i class="bi bi-shield-check"></i></label>
            </div>
            <select id="authRemembering" name="authRemembering" class="form-control">
                <option value="true" <?= setting('App.authRemembering') === "true" ? 'selected' : '' ?>>Buka</option>
                <option value="false" <?= setting('App.authRemembering') === "false" ? 'selected' : '' ?>>Tutup</option>
            </select>
        </div>
    </div>

    <div class="col-md-4 mb-4">
        <label for="authRememberLength" class="">Durasi "Ingat Saya"</label>
        <div class="input-group">
            <div class="input-group-prepend">
                <label class="input-group-text"><i class="bi bi-clock-history"></i></label>
            </div>
            <input type="text" id="authRememberLength" name="authRememberLength" class="form-control upper" value="<?= setting('App.authRememberLength') ?>" required>
        </div>
    </div>

    <div class="col-12">
        <button id="sistemSubmit" class="btn btn-dark float-right" type="submit">Simpan</button>
    </div>
</form>