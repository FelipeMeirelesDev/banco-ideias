<?php
require_once 'auth.php';

apagarCookieLogin();
header('Location: index.php?msg=saiu');
exit;
