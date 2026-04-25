<?php
$dir = __DIR__ . '/includes/PHPMailer/';
$files = ['Exception.php', 'PHPMailer.php', 'SMTP.php'];

foreach ($files as $file) {
    if (file_exists($dir . $file)) {
        $content = file_get_contents($dir . $file);
        // Remove BOM (EF BB BF)
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        file_put_contents($dir . $file, $content);
        echo "Cleaned $file\n";
    }
}
