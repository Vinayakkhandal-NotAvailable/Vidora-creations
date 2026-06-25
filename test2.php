<?php
$ch = curl_init('http://localhost:8000/api/payouts/request.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$result = curl_exec($ch);
if ($result === false) { echo 'cURL Error: ' . curl_error($ch); } else { echo $result; }

