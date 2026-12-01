<?php
$f = fopen('C:/Users/chira/.gemini/antigravity-ide/brain/0bf8b21b-71a0-4b03-b206-953b281fee81/.system_generated/logs/transcript.jsonl', 'r');
while (($line = fgets($f)) !== false) {
    if (strpos($line, 'single.php') !== false) {
        $d = json_decode($line, true);
        echo "Found in step: " . ($d['step_index'] ?? 'none') . " | type: " . ($d['type'] ?? '') . "\n";
    }
}
fclose($f);
