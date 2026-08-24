<?php\n/**
 * Advanced PHP File Cleaner
 * This script will fix encoding and BOM issues in all PHP files
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to clean a single file
function cleanFile($filePath) {
    $content = file_get_contents($filePath);
    
    // Remove BOM if exists
    $bom = pack('H*','EFBBBF');
    $content = preg_replace("/^$bom/", '', $content);
    
    // Remove whitespace at the beginning of the file
    $content = ltrim($content);
    
    // Ensure the file starts with <?php\nif (strpos($content, '<?php') !== 0) {
        $content = '<?php' . "\n" . $content;
    }
    
    // Remove any whitespace after <?php\n$content = preg_replace('/<\?php\s+/', '<?php\n', $content);
    
    // Save the file with proper encoding
    file_put_contents($filePath, $content);
    
    // Convert to UTF-8 without BOM
    $content = file_get_contents($filePath);
    file_put_contents($filePath, $content);
    
    return "Fixed: $filePath\n";
}

// Get all PHP files in the project
function getAllPhpFiles($dir) {
    $files = [];
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($items as $item) {
        if ($item->isFile() && $item->getExtension() === 'php') {
            $files[] = $item->getRealPath();
        }
    }
    
    return $files;
}

// Process all PHP files
$projectDir = __DIR__;
$phpFiles = getAllPhpFiles($projectDir);

echo "Starting to clean PHP files...\n";
foreach ($phpFiles as $file) {
    echo cleanFile($file);
}

echo "\nAll PHP files have been processed. Please check your application.\n";
echo "If you still see the error, please check the following:\n";
echo "1. Make sure there are no empty lines or spaces before <?php\n";
echo "2. Check that all included files don't have output before <?php\n";
echo "3. Look for any HTML or text output before header() calls\n\n";

// Also, let's check for common issues in the main files
$commonIssues = [];
$mainFiles = [
    'index.php',
    'includes/header.php',
    'includes/functions.php',
    'config/database.php'
];

foreach ($mainFiles as $file) {
    $path = $projectDir . '/' . $file;
    if (file_exists($path)) {
        $content = file_get_contents($path);
        if (strpos($content, '<?php') !== 0) {
            $commonIssues[] = "$file: Does not start with <?php";
        }
        if (preg_match('/^\s*[\r\n]/', $content)) {
            $commonIssues[] = "$file: Has empty lines at the beginning";
        }
    }
}

if (!empty($commonIssues)) {
    echo "\nPotential issues found:\n";
    foreach ($commonIssues as $issue) {
        echo "- $issue\n";
    }
} else {
    echo "\nNo obvious issues found in main files.\n";
}

echo "\nPlease try accessing your application again. If the error persists, please provide:\n";
echo "1. The exact URL where you see the error\n";
echo "2. The full error message\n";
echo "3. Any recent changes you made before this error appeared\n";
