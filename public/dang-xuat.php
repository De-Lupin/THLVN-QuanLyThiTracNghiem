<?php
require __DIR__ . '/../app/bootstrap.php';
if (!is_post()) redirect('index.php');
csrf_verify();
logout();
redirect('index.php');
