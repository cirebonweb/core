<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<?php $url = site_url($kind === 'user' ? 'vendor/log-user' : 'profil/riwayat'); ?>
<section class="content"><div class="container-fluid">
    <h2><?= esc($pageTitle) ?></h2>
    <form method="get" action="<?= esc($url, 'attr') ?>" class="mb-3">
        <?php if ($kind === 'user'): ?>
            <label>ID pengguna <input name="target" inputmode="numeric" value="<?= esc($query['target'] ?? '', 'attr') ?>"></label>
        <?php endif ?>
        <label>Aksi <select name="action"><option value="">Semua</option>
            <?php foreach ($actions as $code => $label): ?>
                <option value="<?= esc($code, 'attr') ?>" <?= ($query['action'] ?? '') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach ?>
        </select></label>
        <label>Dari <input type="date" name="from" value="<?= esc($query['from'] ?? '', 'attr') ?>"></label>
        <label>Sampai <input type="date" name="through" value="<?= esc($query['through'] ?? '', 'attr') ?>"></label>
        <button type="submit" class="btn btn-secondary">Terapkan</button>
        <p>Tanggal filter: <?= esc($timezone) ?>. Waktu catatan ditampilkan dalam UTC.</p>
    </form>
    <?php if ($items === []): ?>
        <p>Tidak ada riwayat yang cocok.</p>
    <?php else: ?>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Waktu UTC</th><th>Pengguna</th><th>Pelaku</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($items as $item): ?><tr>
                <td><?= esc($item['utc']) ?></td><td><?= esc($item['target']) ?> (<?= esc($item['target_id']) ?>)</td>
                <td><?= esc($item['actor']) ?></td><td><?= esc($item['action']) ?>
                    <?php if (isset($item['changes']['fields'])): ?>
                        <div><?= esc(implode(', ', $item['changes']['fields'])) ?></div>
                    <?php endif ?>
                    <?php foreach (['groups' => 'Grup', 'permissions' => 'Izin langsung'] as $key => $label): ?>
                        <?php foreach (['added' => 'ditambah', 'removed' => 'dicabut'] as $direction => $verb): ?>
                            <?php if (! empty($item['changes'][$key][$direction])): ?>
                                <div><?= esc($label . ' ' . $verb . ': ' . implode(', ', $item['changes'][$key][$direction])) ?></div>
                            <?php endif ?>
                        <?php endforeach ?>
                    <?php endforeach ?>
                </td>
            </tr><?php endforeach ?></tbody>
        </table></div>
    <?php endif ?>
    <?php if ($next !== null): ?>
        <a href="<?= esc($url . '?' . http_build_query($query + ['cursor' => $next]), 'attr') ?>">Halaman berikutnya</a>
    <?php endif ?>
    <?php if ($kind === 'profile'): ?><p><a href="<?= esc(site_url('profil'), 'attr') ?>">Kembali ke profil</a></p><?php endif ?>
</div></section>
<?= $this->endSection() ?>