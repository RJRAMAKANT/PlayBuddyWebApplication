<?php
require_once __DIR__ . '/../helpers.php';
if (empty($_SESSION['user_id'])) json_out(['admin' => false], 200);
json_out(['admin' => is_admin()]);