<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?><?= $e ? 'Ubah acara' : 'Buat acara' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $errs = session('errors') ?? []; $err = static fn ($f) => isset($errs[$f]) ? '<span class="err" id="' . $f . '-err">' . esc($errs[$f]) . '</span>' : ''; $v = static fn ($f, $d = '') => esc(old($f, $e[$f] ?? $d)); ?>
<div class="crumb"><a href="<?= site_url('admin/events') ?>">Acara</a><span>/</span><span><?= $e ? esc($e['event_name']) : 'Acara baru' ?></span></div>
<div class="title-row"><div><h1><?= $e ? 'Ubah acara' : 'Buat acara' ?></h1><?php if ($e): ?><p class="sub"><a class="card-link" href="<?= site_url('events/' . $e['slug']) ?>">Lihat halaman publik</a></p><?php endif ?></div>
  <?php if ($e): ?><div class="actions"><a class="btn" href="<?= site_url('admin/events/' . $e['id'] . '/tickets') ?>">Kategori tiket</a></div><?php endif ?></div>
<form method="post" action="<?= site_url('admin/events/save') ?>" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $e['id'] ?? '' ?>">
  <div class="grid top">
    <section class="panel" style="grid-column: span 8" aria-labelledby="h-d">
      <header><h2 id="h-d">Data acara</h2></header>
      <div class="form-grid">
        <div class="field full"><label for="en">Nama acara</label><input class="input" id="en" name="event_name" required value="<?= $v('event_name') ?>"><?= $err('event_name') ?></div>
        <div class="field"><label for="ec">Kategori</label><select class="input" id="ec" name="category_id"><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (int) old('category_id', $e['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="ed">Tanggal</label><input class="input" id="ed" type="date" name="event_date" required value="<?= $v('event_date') ?>"><?= $err('event_date') ?></div>
        <div class="field"><label for="es">Jam mulai</label><input class="input" id="es" type="time" name="start_time" required value="<?= esc(substr((string) old('start_time', $e['start_time'] ?? ''), 0, 5)) ?>"><?= $err('start_time') ?></div>
        <div class="field"><label for="ee">Jam selesai</label><input class="input" id="ee" type="time" name="end_time" value="<?= esc(substr((string) old('end_time', $e['end_time'] ?? ''), 0, 5)) ?>"></div>
        <div class="field"><label for="ev">Tempat</label><input class="input" id="ev" name="venue" required value="<?= $v('venue') ?>"><?= $err('venue') ?></div>
        <div class="field"><label for="ek">Kota</label><input class="input" id="ek" name="city" value="<?= $v('city', 'Surabaya') ?>"></div>
        <div class="field full"><label for="ea">Alamat</label><input class="input" id="ea" name="address" value="<?= $v('address') ?>"></div>
        <div class="field full"><label for="ex">Deskripsi</label><textarea class="input" id="ex" name="description" rows="5"><?= $v('description') ?></textarea></div>
      </div>
    </section>
    <div style="grid-column: span 4; display:grid; gap:var(--gap)">
      <section class="panel" aria-labelledby="h-p">
        <header><h2 id="h-p">Poster</h2></header>
        <?php if (! empty($e['poster'])): ?><img src="<?= poster_url($e['poster']) ?>" alt="Poster saat ini" style="width:100%;aspect-ratio:4/5;object-fit:cover;border-radius:6px;margin-bottom:12px"><?php endif ?>
        <div class="field"><label for="ep"><?= empty($e['poster']) ? 'Unggah poster' : 'Ganti poster' ?></label><input id="ep" type="file" name="poster" accept="image/jpeg,image/png,image/webp" aria-describedby="eph poster-err"><span class="hint" id="eph">JPG, PNG, atau WebP, maksimal 2 MB.</span><?= $err('poster') ?></div>
      </section>
      <section class="panel" aria-labelledby="h-s">
        <header><h2 id="h-s">Status tayang</h2></header>
        <?php $st = old('status', $e['status'] ?? 'draft'); $st = $st === 'pending' ? 'published' : $st; ?>
        <div class="checks" style="display:grid;gap:8px">
          <?php foreach (['draft' => 'Draf — belum terlihat publik', 'published' => 'Tayang — tiket bisa dibeli', 'archived' => 'Arsip — disembunyikan dari jadwal'] as $k => $lbl): ?>
            <label><input type="radio" name="status" value="<?= $k ?>" <?= $st === $k ? 'checked' : '' ?>> <?= $lbl ?></label>
          <?php endforeach ?>
        </div>
        <?php if ($approval && me('role') === 'organizer'): ?><p class="hint" style="margin-top:10px">Acara yang ditayangkan menunggu persetujuan admin dulu.</p><?php endif ?>
        <?php if (($e['status'] ?? '') === 'pending'): ?><p style="margin-top:10px"><?= status_pill('pending') ?></p><?php endif ?>
      </section>
      <section class="panel" aria-labelledby="h-o">
        <header><h2 id="h-o">Petugas pintu</h2></header>
        <?php if (! $officers): ?><p class="meta">Belum ada akun petugas aktif.</p><?php endif ?>
        <div class="checks" style="display:grid;gap:8px"><?php foreach ($officers as $o): ?><label><input type="checkbox" name="officers[]" value="<?= $o['id'] ?>" <?= in_array((int) $o['id'], $assigned, true) ? 'checked' : '' ?>> <?= esc($o['name']) ?></label><?php endforeach ?></div>
      </section>
    </div>
  </div>
  <div class="form-actions"><button class="btn primary" type="submit"><?= $e ? 'Simpan perubahan' : 'Simpan dan atur tiket' ?></button><a class="btn ghost" href="<?= site_url('admin/events') ?>">Batal</a></div>
</form>
<?= $this->endSection() ?>
