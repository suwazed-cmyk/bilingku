<?php
/** Settings > Upload Logo: logo yang dipakai template voucher ($logo). Pasangan: pages/settings/uplogo.js */
$dir = ROOT . '/assets/upload';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('act') === 'remove') {
        foreach (glob($dir . '/logo.*') ?: [] as $f) @unlink($f);
        flash('Logo dihapus. Voucher memakai logo bawaan.');
        redirect('uplogo');
    }
    $f = $_FILES['logo'] ?? null;
    if (!$f || empty($f['tmp_name']) || !is_uploaded_file($f['tmp_name'])) { flash('Pilih file gambar dulu.', 'err'); redirect('uplogo'); }
    if ($f['size'] > 1048576) { flash('Ukuran logo paling besar 1 MB.', 'err'); redirect('uplogo'); }
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? '';
    if ($ext === '') { flash('File harus gambar PNG, JPG, GIF, atau WEBP.', 'err'); redirect('uplogo'); }
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    foreach (glob($dir . '/logo.*') ?: [] as $old) @unlink($old);
    if (@move_uploaded_file($f['tmp_name'], $dir . '/logo.' . $ext)) flash('Logo diunggah. Dipakai di semua template voucher.');
    else flash('Logo gagal disimpan. Periksa izin tulis folder assets/.', 'err');
    redirect('uplogo');
}
$logo = vtpl_logo();
page_head('Upload Logo');
echo '<div class="split"><form method="post" class="card" enctype="multipart/form-data">' . csrf_field() . '<div class="cardhead">' . icon('save') . '<strong>Upload Logo</strong></div><div class="cardbody">';
echo '<div class="frow"><label for="u_logo">Logo</label><input id="u_logo" name="logo" type="file" accept="image/png,image/jpeg,image/gif,image/webp" required class="bkfile"></div><p class="hint">PNG, JPG, GIF, atau WEBP, paling besar 1 MB. Dipakai sebagai <code>$logo</code> di template voucher.</p>';
echo '<div class="btnrow formfoot"><span class="spacer"></span>' . (strpos($logo, 'upload/') !== false ? '<button class="btn bad" name="act" value="remove" formnovalidate data-confirm="Hapus logo dan kembali ke logo bawaan?">' . icon('trash') . 'Remove</button>' : '') . '<button class="btn primary" name="act" value="upload">' . icon('up') . 'Upload</button></div></div></form>';
echo '<section class="card"><div class="cardhead">' . icon('eye') . '<strong>Current Logo</strong></div><div class="cardbody logoprev"><img src="' . h($logo) . '" alt="Logo voucher"></div></section></div>';
page_foot();
