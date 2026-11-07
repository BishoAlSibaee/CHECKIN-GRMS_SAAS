<?php
// the router of the static servers of the test copy: a file that exists is sent, anything else is the page of the single page application
$root = $_SERVER['DOCUMENT_ROOT'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file($root . $path)) {
    return false;
}
readfile($root . '/index.html');
