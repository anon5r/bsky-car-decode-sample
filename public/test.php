<?php

require_once '../vendor/autoload.php';

use Anon5r\AtprotoCar\CarReader;

// Example usage
try {
    $file = 'path/to/your.car';
    if (!file_exists($file)) {
        echo "File not found: $file\n";
        exit;
    }

    $reader = new CarReader($file);
    
    echo "Header: " . json_encode($reader->getHeader()) . "\n";
    
    foreach ($reader->readBlocks() as $block) {
        $cidHex = bin2hex($block['cid']);
        echo "Block CID: $cidHex\n";
        
        try {
            $data = $reader->decode($block['data']);
            // echo "Data: " . json_encode($data) . "\n";
        } catch (\Exception $e) {
            echo "Failed to decode block data.\n";
        }
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}

