<?php
// includes/sanitize.php

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function get_post($key, $default = '') {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

function get_get($key, $default = '') {
    return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
}
