<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');

    echo json_encode(array('message' => 'You submitted this id: ' . $_GET['id']));