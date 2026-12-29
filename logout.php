<?php
// Destroys the session and its cookie. "Remember me" keeps only the username
require_once __DIR__ . '/includes/auth.php';
end_session();
header('Location: login.php');
exit;
