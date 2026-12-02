<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
// সেশন পুরোপুরি ধ্বংস করে লগইন পাতায় ফেরত পাঠাও, সফলতার বার্তাসহ।
logout_user(true);
redirect('login.php?logged_out=1');
