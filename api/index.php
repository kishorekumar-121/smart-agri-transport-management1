<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\api\index.php
// Gateway router to run multi-page PHP on Vercel Serverless Functions

$request = $_SERVER['REQUEST_URI'];
$path = parse_url($request, PHP_URL_PATH);

// Normalize path (remove leading slash)
$path = ltrim($path, '/');

if ($path === '' || $path === '/') {
    $file = 'index.php';
} else {
    $file = $path;
    // Append .php if extension is missing
    if (!str_ends_with($file, '.php') && !file_exists(__DIR__ . '/../' . $file) && file_exists(__DIR__ . '/../' . $file . '.php')) {
        $file .= '.php';
    }
}

$realBase = realpath(__DIR__ . '/../');
$target = realpath(__DIR__ . '/../' . $file);

// Security: ensure target file exists and is within the project directory
if ($target && str_starts_with($target, $realBase) && is_file($target)) {
    // Change directory to the target file's folder so relative includes work
    chdir(dirname($target));
    require $target;
} else {
    http_response_code(404);
    echo "<h3>404 Not Found</h3>";
    echo "The requested resource <i>" . htmlspecialchars($file) . "</i> could not be found.";
}
?>
