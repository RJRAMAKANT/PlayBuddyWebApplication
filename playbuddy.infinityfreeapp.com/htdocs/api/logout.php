<?php
require_once __DIR__ . '/../helpers.php';
session_destroy();
json_out(['success' => true]);