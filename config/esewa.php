<?php
return [
    "manual" => [
        "esewa_id"     => "9762565547",
        "account_name" => "Sujan Khanal",
        "qr_image"     => "assets/images/esewa-qr-placeholder.png",
        
    ],

    "environment" => "test",   

    "test" => [
        "product_code" => "EPAYTEST",
        "secret_key"   => "8gBm/:&EnhH.1/q",
        "form_url"     => "https://rc-epay.esewa.com.np/api/epay/main/v2/form",
      
        "status_url"   => "https://uat.esewa.com.np/api/epay/transaction/status/",
    ],

    "production" => [
        "product_code" => "YOUR_LIVE_PRODUCT_CODE",
        "secret_key"   => "YOUR_LIVE_SECRET_KEY",
        "form_url"     => "https://epay.esewa.com.np/api/epay/main/v2/form",
        "status_url"   => "https://epay.esewa.com.np/api/epay/transaction/status/",
    ],

    "success_url" => "http://localhost/sewasathi/api/payment/success.php",
    "failure_url" => "http://localhost/sewasathi/api/payment/failure.php",
];
