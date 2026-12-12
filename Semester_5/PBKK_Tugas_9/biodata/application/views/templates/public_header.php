<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= html_escape($judul) ?> | Biodata <?= html_escape($p['panggilan']) ?></title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;800&display=swap">
	<style>
		body { font-family: Nunito, sans-serif; background: #f6f7fb; color: #2d3142; }
		.navbar-brand { font-weight: 800; letter-spacing: .5px; }
		.hero { background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); color: #fff; padding: 4rem 0 5rem; }
		.monogram { width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.15); border: 4px solid rgba(255,255,255,.6);
			display: flex; align-items: center; justify-content: center; font-size: 3rem; font-weight: 800; }
		.card { border: 0; border-radius: .75rem; box-shadow: 0 .15rem 1.75rem rgba(58,59,69,.08); }
		.fakta { margin-top: -3rem; position: relative; }
		.fakta i { font-size: 1.6rem; color: #4e73df; }
		.badge-soft { background: #e8edfb; color: #224abe; font-weight: 600; padding: .5em .8em; margin: 0 .25rem .5rem 0; }
		footer { color: #858796; }
	</style>
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-md navbar-dark bg-primary">
	<div class="container">
		<a class="navbar-brand" href="<?= site_url('welcome') ?>"><i class="fas fa-id-card mr-1"></i> Biodata</a>
		<button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
		<div class="collapse navbar-collapse" id="nav">
			<ul class="navbar-nav ml-auto">
				<?php foreach (array('welcome' => 'Welcome', 'about' => 'About', 'contact' => 'Contact') as $url => $label): ?>
				<li class="nav-item<?= $judul === $label ? ' active' : '' ?>"><a class="nav-link" href="<?= site_url($url) ?>"><?= $label ?></a></li>
				<?php endforeach; ?>
				<li class="nav-item ml-md-2"><a class="btn btn-light btn-sm mt-1 font-weight-bold text-primary" href="<?= site_url('auth') ?>"><i class="fas fa-sign-in-alt"></i> Masuk</a></li>
			</ul>
		</div>
	</div>
</nav>
<main class="flex-grow-1">
