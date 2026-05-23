<?php
// fix-sessions.php - Run this once to fix all files
$files = [
    'index.php',
    'login.php', 
    'register.php',
    'detection.php',
    'help.php',
    'report.php',
    'resources.php',
    'chat.php'
];

$initCode = "<?php\n// Start session at the very beginning\nrequire_once 'includes/session-init.php';\n?>\n";

foreach ($files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Check if file already has PHP opening tag
        if (strpos($content, '<?php') === 0) {
            // Already has PHP tag, check if it has session start
            if (strpos($content, 'session_start') === false && 
                strpos($content, 'session-init.php') === false) {
                // Add after first PHP tag
                $content = preg_replace('/<\?php/', "<?php\nrequire_once 'includes/session-init.php';", $content, 1);
            }
        } else {
            // Add PHP tag with session init
            $content = $initCode . $content;
        }
        
        file_put_contents($file, $content);
        echo "Updated: $file<br>";
    }
}
echo "Done!";
?>