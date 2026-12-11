<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
if (!current_user() || !can('operator')) json_out(['ok' => false, 'error' => 'Akses ditolak.'], 403);

$a = get('a');
try {
    if ($a === 'logo_list') {
        $items = array_map(fn($r) => ['id' => (int)$r['id'], 'nama' => $r['nama'], 'path' => $r['file'], 'url' => url($r['file'])], rows('SELECT id,nama,file FROM logos ORDER BY id'));
        json_out(['ok' => true, 'items' => $items]);
    }
    if (!is_post()) json_out(['ok' => false, 'error' => 'Metode tidak valid.'], 405);
    csrf_check();
    if ($a === 'logo_upload') {
        $up = save_upload('file', 'logo', ['png', 'jpg', 'jpeg', 'webp', 'gif'], 2);
        if (!$up) throw new RuntimeException('Pilih berkas gambar logo.');
        $nama = mb_substr(post('nama', 'Logo'), 0, 100);
        $id = insert('logos', ['nama' => $nama, 'file' => $up['path'], 'created_at' => now()]);
        log_act('Unggah logo', $nama);
        json_out(['ok' => true, 'item' => ['id' => $id, 'nama' => $nama, 'path' => $up['path'], 'url' => url($up['path'])]]);
    }
    if ($a === 'logo_delete') {
        $r = row('SELECT * FROM logos WHERE id=?', [(int)post('id')]);
        if (!$r) throw new RuntimeException('Logo tidak ditemukan.');
        if ($r['file'] === 'assets/img/logo.png') throw new RuntimeException('Logo bawaan Satpol PP tidak bisa dihapus.');
        delete_file($r['file']);
        q('DELETE FROM logos WHERE id=?', [$r['id']]);
        json_out(['ok' => true]);
    }
    if ($a === 'mark_sent') {
        $id = (int)post('id');
        q("UPDATE surat_keluar SET status='Terkirim', updated_at=? WHERE id=?", [now(), $id]);
        log_act('Surat dikirim', '#' . $id . ' via WhatsApp');
        json_out(['ok' => true]);
    }
    json_out(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => $e->getMessage()], 400);
}
