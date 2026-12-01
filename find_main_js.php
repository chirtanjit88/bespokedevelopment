<?php
$f = fopen('C:/Users/chira/.gemini/antigravity-ide/brain/0bf8b21b-71a0-4b03-b206-953b281fee81/.system_generated/logs/transcript.jsonl', 'r');
while (($line = fgets($f)) !== false) {
    if (strpos($line, 'main.js') !== false) {
        $d = json_decode($line, true);
        if (isset($d['step_index']) && $d['step_index'] == 465) {
            echo "Step 465:\n";
            print_r($d['tool_calls']);
        }
    }
}
fclose($f);
