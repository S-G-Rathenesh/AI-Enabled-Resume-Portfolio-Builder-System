<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
session_unset();
session_destroy();
header('Location: ' . base_url('index.html'));
exit;
