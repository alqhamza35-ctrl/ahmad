<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once 'db.php';

$action = $_GET['action'] ?? '';

if ($action === 'analyze_code' && isset($_POST['code'])) {
    $code = $_POST['code'];
    $lang = $_POST['lang'] ?? 'auto';

    $result = [
        'original' => $code,
        'fixed' => $code,
        'issues' => [],
        'has_errors' => false,
        'explanation' => ''
    ];

    // 1. تخزين الكود في ملف مؤقت وفحصه بـ php -l
    if ($lang === 'php' || ($lang === 'auto' && preg_match('/^<\?php/i', trim($code)))) {
        $tmp = tempnam(sys_get_temp_dir(), 'debug_') . '.php';
        file_put_contents($tmp, $code);
        $output = [];
        $exit_code = 0;
        exec("php -l \"$tmp\" 2>&1", $output, $exit_code);
        unlink($tmp);

        if ($exit_code !== 0) {
            $result['has_errors'] = true;
            foreach ($output as $line) {
                if (stripos($line, 'Parse error') !== false || stripos($line, 'Fatal error') !== false) {
                    $result['issues'][] = ['type' => 'syntax', 'message' => trim($line)];
                }
            }
        }
    }

    // 2. فحص أمني بسيط
    if (stripos($code, 'SELECT') !== false || stripos($code, 'INSERT') !== false || stripos($code, 'DELETE') !== false) {
        // SQL Injection check
        if (preg_match('/\$\w+\s*\.\s*[\'"]/', $code) && !preg_match('/prepare|execute|bind/i', $code)) {
            $result['issues'][] = [
                'type' => 'security',
                'message' => '⚠️ استخدم prepared statements بدلاً من concat المتغيرات (SQL Injection خطر)'
            ];
        }
    }

    // 3. فحص ثغرات XSS في PHP
    if (preg_match('/echo\s+\$/', $code) && !preg_match('/htmlspecialchars|htmlentities|strip_tags/i', $code)) {
        $result['issues'][] = [
            'type' => 'security',
            'message' => '⚠️ استخدم htmlspecialchars() عند طباعة متغيرات user input (XSS خطر)'
        ];
    }

    // 4. فحص common JS issues
    if ($lang === 'javascript' || ($lang === 'auto' && strpos($code, 'function') !== false)) {
        $lines = explode("\n", $code);
        foreach ($lines as $i => $line) {
            $lineNum = $i + 1;
            $trimmed = trim($line);
            // Missing semicolon (not after blocks, comments, or empty lines)
            if (preg_match('/^(let|var|const|return|console|document|window|this\.)/', $trimmed) && 
                !preg_match('/[;{})\]]\s*$/', $trimmed) && 
                !preg_match('/^\s*[{}]\s*$/', $trimmed) &&
                !preg_match('/^\s*\/\//', $trimmed)) {
                $result['issues'][] = [
                    'type' => 'style',
                    'message' => "السطر $lineNum: قد يكون هناك فاصلة منقوطة (;) ناقصة"
                ];
            }
        }
    }

    // 5. إنشاء الكود المعدّل (محاكاة تصحيح بسيطة)
    $fixed = $code;
    // PHP: إضافة <?php تلقائياً إذا كانت موجودة
    if ($lang === 'php' || ($lang === 'auto' && (strpos($code, '<?php') !== false || strpos($code, 'echo') !== false || strpos($code, '$') !== false))) {
        if (strpos($fixed, '<?php') === false && preg_match('/^\s*(\$|echo|function|if|foreach|while)/', $fixed)) {
            $fixed = "<?php\n" . $fixed;
        }
        // إضافة فاصلة منقوطة ناقصة
        $lines = explode("\n", $fixed);
        foreach ($lines as &$line) {
            $trimmed = trim($line);
            if (preg_match('/^\s*(echo|print|return|\$[\w]+[\s]*=|break|continue)\s*/', $trimmed) && 
                !preg_match('/[;{})\]]\s*$/', $trimmed) && 
                !preg_match('/^\s*[{}]\s*$/', $trimmed) &&
                !preg_match('/^\s*\/\//', $trimmed)) {
                $line = rtrim($line) . ';';
            }
        }
        $fixed = implode("\n", $lines);
    }

    if ($result['has_errors'] || !empty($result['issues'])) {
        $result['fixed'] = $fixed;
        $total = count($result['issues']);
        $result['explanation'] = "تم العثور على $total مشكلة:\n";
        foreach ($result['issues'] as $issue) {
            $result['explanation'] .= "• {$issue['message']}\n";
        }
        if ($fixed !== $code) {
            $result['explanation'] .= "\n✅ تم اقتراح تصحيح تلقائي لبعض المشاكل.";
        }
    } else {
        $result['explanation'] = "✅ لا توجد أخطاء واضحة في الكود.";
    }

    echo json_encode($result);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Invalid request']);
