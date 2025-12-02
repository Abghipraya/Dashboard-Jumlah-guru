<?php
if (session_status()===PHP_SESSION_NONE) session_start();

// Prevent cached pages from being displayed after logout
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Destroy session
session_unset();
session_destroy();

// Clear session cookie (best-effort)
if (ini_get('session.use_cookies')) {
	$params = session_get_cookie_params();
	setcookie(session_name(), '', time() - 42000,
		$params['path'], $params['domain'], $params['secure'], $params['httponly']
	);
}

header('Location: login.php');
exit;
