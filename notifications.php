<?php
session_start();
header('Content-Type: application/json');
$action = $_GET['action'] ?? '';
if ($action === 'clear') {
  $_SESSION['notifications'] = [];
  echo json_encode(['status'=>'ok']);
  exit;
}
http_response_code(400);
echo json_encode(['status'=>'error','msg'=>'Unknown action']);
