<?php
require __DIR__ . "/frame.php";
cap_session();
$_SESSION = [];
session_destroy();
header("Location: ../login.html");
