<?php\n/**
 * Script to fix PHP files with BOM, whitespace, or encoding issues
 */

// Function to remove BOM and trim whitespace from files
function cleanPhpFile($file) {
    $content = file_get_contents($file);
    
    // Remove BOM if it exists
    $bom = pack('H*','EFBBBF');
    $content = preg_replace("/^$bom/", '', $content);
    
    // Remove whitespace before <?php\n$content = preg_replace('/^\s*<\?php/', '<?php', $content);
    
    // Ensure there's no whitespace before opening PHP tag
    if (strpos(trim($content), '<?php') !== 0) {
        $content = '<?php' . "\n" . ltrim($content);
    }
    
    // Save the cleaned content
    file_put_contents($file, $content);
    return "Cleaned: $file\n";
}

// Get all PHP files in the project
$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(__DIR__),
    RecursiveIteratorIterator::LEAVES_ONLY
);

// Process each PHP file
foreach ($files as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        echo cleanPhpFile($file->getRealPath());
    }
}

echo "\nAll PHP files have been processed.\n";
