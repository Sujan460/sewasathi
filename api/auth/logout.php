<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../../app/Session.php";

$_SESSION = [];
session_destroy();

echo json_encode(["success" => true, "message" => "Logged out."]);
