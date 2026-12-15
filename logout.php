<?php
require_once __DIR__ . '/includes/session_helper.php';
dlsb_session_init();
dlsb_clear_auth();
header("Location: login.php");
exit;
