<?php
// auth/logout.php
session_name('creator_session');
session_start();
session_unset();
session_destroy();
header('Location: login.php');
exit;
