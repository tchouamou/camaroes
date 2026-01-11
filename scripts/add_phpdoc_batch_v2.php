<?php
// Safer PHPDoc inserter. It inserts a class-level docblock before real class declarations
// and a minimal docblock before public methods, skipping occurrences inside comments.
// Usage: php add_phpdoc_batch_v2.php file1.php file2.php ...

if ($argc < 2) {
    echo "Usage: php add_phpdoc_batch_v2.php file1.php file2.php ...\n";
    exit(1);
}

function is_docblock($lines, $index) {
    // look backwards for first non-empty line; return true if it starts with '/**'
    for ($i = $index -1; $i >= 0 && $i >= $index-10; $i--) {
        if (trim($lines[$i]) === '') continue;
        return strpos(trim($lines[$i]), '/**') === 0;
    }
    return false;
}

function process_file($file) {
    $lines = file($file, FILE_IGNORE_NEW_LINES);
    $out = [];
    $changed = false;
    $count = count($lines);
    for ($i=0; $i<$count; $i++) {
        $line = $lines[$i];
        // class declaration at line start (not in comment)
        if (preg_match('/^\s*(?:abstract\s+|final\s+)?class\s+([A-Za-z_][A-Za-z0-9_]*)/i', $line, $m)) {
            // ensure not inside a comment block: check previous lines for '/*' without '*/'
            $in_comment = false;
            for ($j = $i-1; $j>=0 && $j>= $i-20; $j--) {
                if (strpos($lines[$j], '*/') !== false) break;
                if (strpos($lines[$j], '/*') !== false) { $in_comment = true; break; }
            }
            if (!$in_comment && !is_docblock($lines, $i)) {
                $classname = $m[1];
                $doc = [];
                $doc[] = '/**';
                $doc[] = ' * Class ' . $classname;
                $doc[] = ' *';
                $doc[] = ' * TODO: add class description.';
                $doc[] = ' *';
                $doc[] = ' * @package Camaroes';
                $doc[] = ' */';
                foreach ($doc as $dline) $out[] = $dline;
                $changed = true;
            }
            $out[] = $line;
            continue;
        }
        // public function
        if (preg_match('/^\s*public\s+function\s+&?\s*([A-Za-z_][A-Za-z0-9_]*)\s*\((.*)\)/i', $line, $m)) {
            if (!is_docblock($lines, $i)) {
                $name = $m[1];
                $paramstr = trim($m[2]);
                $doc = [];
                $doc[] = '/**';
                $doc[] = " * TODO: document $name.";
                if ($paramstr !== '') {
                    $parts = preg_split('/,\s*/', $paramstr);
                    foreach ($parts as $p) {
                        if (preg_match('/(\$[A-Za-z0-9_]+)/', $p, $pm)) {
                            $doc[] = ' * @param mixed ' . $pm[1];
                        }
                    }
                }
                $doc[] = ' * @return mixed';
                $doc[] = ' */';
                foreach ($doc as $dline) $out[] = $dline;
                $changed = true;
            }
            $out[] = $line;
            continue;
        }
        $out[] = $line;
    }
    if ($changed) {
        file_put_contents($file, implode("\n", $out) . "\n");
        return true;
    }
    return false;
}

$modified = [];
for ($i = 1; $i < $argc; $i++) {
    $file = $argv[$i];
    if (!file_exists($file)) { echo "skip missing: $file\n"; continue; }
    echo "Processing $file...\n";
    $ok = process_file($file);
    if ($ok) { echo "updated: $file\n"; $modified[] = $file; } else { echo "no change: $file\n"; }
}
if ($modified) {
    echo "Modified files:\n" . implode("\n", $modified) . "\n";
}
exit(0);
