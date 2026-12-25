<?php
require_once __DIR__ . '/auth.php';
eaes_require('pelajar');
include __DIR__ . '/sambung.php';
require __DIR__ . '/profile_page.php';
profile_page($hubung);
