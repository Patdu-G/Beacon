<?php
require __DIR__ . '/_bootstrap.php';
Api::allow('POST');
ApiAuth::user();
Api::json(['ok' => true]);
