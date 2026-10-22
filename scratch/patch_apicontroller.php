<?php
$filePath = 'C:\xampp\htdocs\TPHL-ERP\app\controllers\ApiController.php';
if (!file_exists($filePath)) {
    die("File not found\n");
}
$content = file_get_contents($filePath);
$pattern = "/('phone'\s*=>\s*\\\$phone,)(\s*)('savedProperties'\s*=>\s*\\\$savedProperties,)/";
$replacement = "$1$2'type'            => \$onboard['type'] ?? '',$2$3";

if (preg_match($pattern, $content)) {
    $content = preg_replace($pattern, $replacement, $content);
    $result = file_put_contents($filePath, $content);
    if ($result) {
        echo "Successfully updated ApiController.php\n";
    } else {
        echo "Failed to write to file\n";
    }
} else {
    echo "Target string not found in file\n";
}
