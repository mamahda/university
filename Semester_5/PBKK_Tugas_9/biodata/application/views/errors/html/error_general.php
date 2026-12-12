<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= strip_tags($heading) ?></title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;800&display=swap">
	<style>body{font-family:Nunito,sans-serif;background:#f6f7fb}.kode{font-size:6rem;font-weight:800;color:#e74a3b;line-height:1}</style>
</head>
<body class="d-flex align-items-center min-vh-100">
	<div class="container text-center">
		<div class="kode"><?= (int) $status_code ?></div>
		<h1 class="h3 font-weight-bold mt-3"><?= $heading ?></h1>
		<div class="text-muted mb-4"><?= $message ?></div>
		<a class="btn btn-primary" href="javascript:history.back()">Kembali</a>
	</div>
</body>
</html>
