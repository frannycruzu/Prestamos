<?php require_once __DIR__ . '/config/app.php'; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="base-url" content="<?= BASE_URL ?>">
<title><?= htmlspecialchars($tituloPagina ?? 'CrediGest', ENT_QUOTES, 'UTF-8') ?></title>

<link rel="stylesheet" href="../src/css/bootstrap.min.css">

<link rel="stylesheet" href="../src/css/datatables.min.css">

<link rel="stylesheet" href="../src/css/all.min.css">

<link rel="stylesheet" href="../src/css/navbar.css?v=<?= APP_VERSION ?>">

<link rel="stylesheet" href="../src/css/general.css?v=<?= APP_VERSION ?>">
