<?php

$url = "http://localhost/api/callback/thesieure_callback.php";

$data = [
    'request_id'     => 'CARD_VIETTEL_1989774528_7134',
    'status'         => 1,
    'declared_value' => 500000,
    'value'          => 500000,
    'amount'         => 500000,
    'code'           => '987631321002',
    'serial'         => '343456789215',
    'telco'          => 'VINAPHONE',
    'message'        => 'TEST CALLBACK',
    'sign'           => md5('eee603362d0a1940579e867dd7f3e6b8' . '987631321002' . '343456789215')
];

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query($data),
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/x-www-form-urlencoded'
    ]
]);

$response = curl_exec($ch);

if ($response === false) {
    echo "❌ CURL ERROR: " . curl_error($ch);
} else {
    echo "✅ CALLBACK RESPONSE:\n";
    echo $response;
}

curl_close($ch);
