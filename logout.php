<?php
require __DIR__ . '/includes/bootstrap.php';
require_post_csrf();
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'You have signed out.');
redirect('login.php');
