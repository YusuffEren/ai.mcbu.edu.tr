<?php
echo "PHP Version: " . PHP_VERSION . "\n";
echo "Loaded php.ini: " . php_ini_loaded_file() . "\n";
echo "extension_dir: " . ini_get('extension_dir') . "\n";
echo "curl: " . (extension_loaded('curl') ? 'YES' : 'NO') . "\n";
echo "openssl: " . (extension_loaded('openssl') ? 'YES' : 'NO') . "\n";
