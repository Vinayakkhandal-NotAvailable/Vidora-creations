<?php
require 'config/app.php';
require 'config/database.php';
session_name('creator_session');
session_start();
$_SESSION['creator'] = ['id' => 3];
session_write_close();
$ch = curl_init('http://localhost:8000/api/payouts/request.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, ['amount' => 10, 'method' => 'UPI', 'account_name' => 'John Doe', 'destination' => 'john@upi']);
curl_setopt($ch, CURLOPT_COOKIE, 'creator_session=' . session_id());
echo curl_exec($ch);

