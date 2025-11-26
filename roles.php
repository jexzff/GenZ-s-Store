<?php
session_start();
$role = $_GET['role'] ?? '';
$allowed = ['admin','user','courier'];
if (in_array($role, $allowed, true)) {
  $_SESSION['role'] = $role;
  header('Content-Type: application/json');
  echo json_encode(['status'=>'ok','role'=>$role]);
} else {
  http_response_code(400);
  header('Content-Type: application/json');
  echo json_encode(['status'=>'error','msg'=>'Invalid role']);
}
