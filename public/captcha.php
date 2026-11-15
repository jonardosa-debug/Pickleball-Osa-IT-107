<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

$length = max(5, min(6, (int) config('captcha.length', 6)));
$code = captcha_code($length);
captcha_store($code);
captcha_image($code);
