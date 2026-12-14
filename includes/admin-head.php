  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · BEACON</title>
  <link rel="icon" type="image/svg+xml" href="../assets/img/beacon-logo.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/beacon.css?v=<?= filemtime(__DIR__ . '/../assets/css/beacon.css') ?>" rel="stylesheet">
<?php if (!empty($withMap)) echo '  ' . map_assets('../') . "\n"; ?>
<?php if (!empty($withLive)) echo '  ' . live_assets('../') . "\n"; ?>
