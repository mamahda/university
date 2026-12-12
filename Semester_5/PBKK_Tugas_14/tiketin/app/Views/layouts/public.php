<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($this->renderSection('title') ?: 'TIKETIN') ?></title>
<meta name="description" content="TIKETIN: tiket seminar, konser, workshop, festival, dan kegiatan komunitas di Surabaya. Bayar online, masuk dengan QR.">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' fill='%23456f3a'/%3E%3Cpath d='M8 9h16v4H18v11h-4V13H8z' fill='%23fff'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Chivo:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/css/site.css') ?>">
<script>document.documentElement.classList.add('js')</script>
</head>
<body>
<a class="skip" href="#isi">Lompat ke isi</a>
<?= $this->renderSection('content') ?>
<script src="<?= base_url('assets/js/site.js') ?>" defer></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
