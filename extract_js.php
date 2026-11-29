<?php
$c = file_get_contents('scan.php');
preg_match_all('#<script.*?>([\s\S]*?)</script>#i', $c, $m);
$js = $m[1][0];
file_put_contents('extracted_scan.js', $js);
echo "Extracted JS length: " . strlen($js) . " bytes\n";
