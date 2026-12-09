<?php require __DIR__.'/inc.php';
$_SESSION=[];session_destroy();header('Location: '.BASE.'/index.php');
