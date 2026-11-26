<?php
declare(strict_types=1);
require_once __DIR__.'/inc/bootstrap.php';
postOnly(); logout_user(); redirect('index.php');
