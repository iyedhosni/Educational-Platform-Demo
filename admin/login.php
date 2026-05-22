<?php
require_once '../config/config.php';
$loginUrl = rtrim(get_setting('site_url', SITE_URL), '/') . '/login.php';
header('Location: ' . $loginUrl);
exit();
