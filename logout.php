<?php
require_once __DIR__ . '/includes/data.php';

ensure_session_started();
revoke_current_user_session();
clear_authenticated_user();
session_regenerate_id(true);

$target = resolve_auth_redirect_target($_GET['redirect'] ?? 'index.php', 'index.php');
header('Location: ' . $target, true, 302);
exit;
