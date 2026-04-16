<?php
// header.php
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <title><?= get_setting('site_name') ?></title>
    <link rel="shortcut icon" type="image/x-icon" href="/favicon.ico" />

    <meta name="description" content="<?= get_setting('site_description') ?>" />
    <meta name="keywords" content="<?= get_setting('site_keywords') ?>" />

    <meta property="og:type" content="website" />
    <meta property="og:title" content="<?= get_setting('site_name') ?>" />
    <meta property="og:description" content="<?= get_setting('site_description') ?>" />
    <meta property="og:site_name" content="<?= get_setting('site_name') ?>" />
    <meta property="og:image" content="/assets/frontend/teaser/images/thumb.png" />

    <link rel="stylesheet" href="/assets/frontend/home/v1/css/slick-theme.css" />
    <link rel="stylesheet" href="/assets/frontend/home/v1/css/slick.css" />
    <link rel="stylesheet" href="/assets/frontend/home/v1/css/jquery.fancybox.min.css" />
    <link rel="stylesheet" href="/assets/frontend/home/v1/css/aos.css" />
    <link rel="stylesheet" href="/assets/frontend/home/v1/css/stylea6ca.css?v=919" />
    <link rel="stylesheet" href="/assets/css/auth.css" />
</head>
<body>
