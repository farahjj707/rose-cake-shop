<?php
$SMTP_HOST = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
$SMTP_PORT = (int)(getenv('SMTP_PORT') ?: 465);
$SMTP_USER = getenv('SMTP_USER') ?: '';
$SMTP_PASS = getenv('SMTP_PASS') ?: '';
$SMTP_FROM_EMAIL = $SMTP_USER;
$SMTP_FROM_NAME = 'Rosé Cake Shop';
