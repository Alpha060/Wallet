<?php
// helpers.php - Core helper utilities for sessions, CSRF, uploads, and data validation

// Secure, persistent session startup (survives git pull & shared-host /tmp cleanups)
function initSession() {
    if (session_status() === PHP_SESSION_NONE) {
        $sessionDir = dirname(__DIR__) . '/storage/sessions';
        if (!is_dir($sessionDir)) {
            @mkdir($sessionDir, 0700, true);
        }
        if (is_dir($sessionDir) && is_writable($sessionDir)) {
            session_save_path($sessionDir);
        }

        $lifetime = 60 * 60 * 24 * 30; // 30 days
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                   (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        ini_set('session.gc_maxlifetime', (string)$lifetime);
        ini_set('session.cookie_lifetime', (string)$lifetime);
        ini_set('session.cookie_httponly', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_path', '/');
        if ($isHttps) {
            ini_set('session.cookie_secure', '1');
        }

        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

// Global dictionary for translation
$langDict = [];

function __($key) {
    global $langDict;
    // Load dictionary once
    if (empty($langDict)) {
        if (file_exists(__DIR__ . '/lang.php')) {
            $langDict = require __DIR__ . '/lang.php';
        }
    }
    
    // Check user language preference
    $lang = $_COOKIE['lang'] ?? 'en';
    
    if ($lang === 'hi' && isset($langDict[$key])) {
        return $langDict[$key];
    }
    
    return $key;
}

// Response helpers
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function jsonError($message, $statusCode = 400, $code = 'BAD_REQUEST') {
    jsonResponse([
        'error' => [
            'code' => $code,
            'message' => $message,
            'timestamp' => date('c')
        ]
    ], $statusCode);
}

// CSRF Protection
function generateCsrfToken() {
    initSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken($token) {
    initSession();
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Authentication Guards
function getAuthenticatedUser() {
    initSession();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'],
        'email' => $_SESSION['email'],
        'name' => $_SESSION['name'] ?? null,
        'isAdmin' => !empty($_SESSION['is_admin'])
    ];
}

function requireAuth() {
    $user = getAuthenticatedUser();
    if (!$user) {
        if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
            jsonError('Missing or invalid authentication', 401, 'UNAUTHORIZED');
        } else {
            header('Location: /login');
            exit;
        }
    }
    
    // Check if user is active
    global $pdo;
    if (!isset($pdo)) {
        require_once __DIR__ . '/db.php';
    }
    if (!$user['isAdmin']) {
        $stmt = $pdo->prepare('SELECT is_active, deleted_at, pan_number, date_of_birth FROM users WHERE id = :id');
        $stmt->execute(['id' => $user['id']]);
        $dbUser = $stmt->fetch();
        if (!$dbUser || !$dbUser['is_active'] || !empty($dbUser['deleted_at'])) {
            session_destroy();
            if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
                jsonError('Your account has been deactivated. Please contact admin.', 403, 'ACCOUNT_DEACTIVATED');
            } else {
                header('Location: /login?error=deactivated');
                exit;
            }
        }
        $user['hasKyc'] = !empty($dbUser['pan_number']) && !empty($dbUser['date_of_birth']);
    } else {
        $user['hasKyc'] = true;
    }
    return $user;
}

function requireAdmin() {
    $user = requireAuth();
    if (!$user['isAdmin']) {
        if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
            jsonError('Admin access required', 403, 'FORBIDDEN');
        } else {
            header('Location: /dashboard');
            exit;
        }
    }
    return $user;
}

function requireUser() {
    $user = requireAuth();
    if (!empty($user['isAdmin'])) {
        if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
            jsonError('User access required', 403, 'FORBIDDEN');
        } else {
            header('Location: /admin');
            exit;
        }
    }
    return $user;
}

// Password hashing and comparison
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

function comparePassword($password, $hash) {
    return password_verify($password, $hash);
}

// Safe Image Resizing and Optimization using GD
function imageToBase64($sourcePath, $maxWidth = 800, $quality = 70) {
    if (!extension_loaded('gd')) {
        // Fallback if GD is missing: just base64 encode the raw file
        $data = file_get_contents($sourcePath);
        $mime = mime_content_type($sourcePath);
        return 'data:' . $mime . ';base64,' . base64_encode($data);
    }

    list($width, $height, $type) = getimagesize($sourcePath);
    if (!$width || !$height) return false;

    // Load source
    $srcImage = null;
    switch ($type) {
        case IMAGETYPE_JPEG: $srcImage = imagecreatefromjpeg($sourcePath); break;
        case IMAGETYPE_PNG: $srcImage = imagecreatefrompng($sourcePath); break;
        case IMAGETYPE_GIF: $srcImage = imagecreatefromgif($sourcePath); break;
        case IMAGETYPE_WEBP:
            if (function_exists('imagecreatefromwebp')) $srcImage = imagecreatefromwebp($sourcePath);
            break;
    }

    if (!$srcImage) {
        // Unrecognized format by GD, fallback to raw base64
        $data = file_get_contents($sourcePath);
        $mime = mime_content_type($sourcePath);
        return 'data:' . $mime . ';base64,' . base64_encode($data);
    }

    // Calculate dimensions
    $newWidth = $width;
    $newHeight = $height;
    if ($width > $maxWidth) {
        $newWidth = $maxWidth;
        $newHeight = (int)($height * ($maxWidth / $width));
    }

    // Resize
    $dstImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Convert everything to JPEG to save space, fill transparent background with white
    $white = imagecolorallocate($dstImage, 255, 255, 255);
    imagefill($dstImage, 0, 0, $white);
    
    imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    // Capture output buffering
    ob_start();
    imagejpeg($dstImage, null, $quality);
    $imageData = ob_get_clean();

    imagedestroy($srcImage);
    imagedestroy($dstImage);

    return 'data:image/jpeg;base64,' . base64_encode($imageData);
}

// Image upload and validate wrapper (now returns Base64 data URI instead of saving to disk)
function handleUploadedFile($fileInputName, $targetDir = 'uploads') {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'No file uploaded or upload error occurred'];
    }

    $file = $_FILES[$fileInputName];
    $size = $file['size'];
    $tmpName = $file['tmp_name'];
    $mimetype = mime_content_type($tmpName);

    // Validate size (5MB limit)
    if ($size > 5 * 1024 * 1024) {
        return ['error' => 'File size exceeds 5MB limit'];
    }

    // Validate MIME type
    $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mimetype, $allowedMimes)) {
        return ['error' => 'Invalid file format. Only JPEG, PNG, WEBP, and GIF are allowed.'];
    }

    // Compress and convert to Base64
    $base64 = imageToBase64($tmpName);
    
    if ($base64) {
        // Return the base64 string directly as the 'path'
        return ['filename' => 'base64_image', 'path' => $base64];
    }

    return ['error' => 'Failed to process and optimize image'];
}

// Convert amount (paise to rupees formatted)
function formatRupees($paise) {
    return '₹' . number_format($paise / 100, 2, '.', ',');
}

// Helper to safely cast or format integers/strings
function validateUPI($upi) {
    return preg_match('/^[a-zA-Z0-9._-]+@[a-zA-Z0-9]+$/', $upi);
}

function validateIFSC($ifsc) {
    return preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc);
}

function validateMobileNumber($mobile) {
    return preg_match('/^[6-9][0-9]{9}$/', $mobile);
}

function validateAadharNumber($aadhar) {
    return preg_match('/^[0-9]{12}$/', $aadhar);
}

function validatePAN($pan) {
    return preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', strtoupper($pan));
}

function enforceSessionRateLimit($key, $maxAttempts, $windowSeconds) {
    initSession();
    $now = time();
    $bucketKey = 'rate_limit_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $key);
    $bucket = $_SESSION[$bucketKey] ?? ['count' => 0, 'reset_at' => $now + $windowSeconds];

    if ($now >= ($bucket['reset_at'] ?? 0)) {
        $bucket = ['count' => 0, 'reset_at' => $now + $windowSeconds];
    }

    $bucket['count']++;
    $_SESSION[$bucketKey] = $bucket;

    if ($bucket['count'] > $maxAttempts) {
        $wait = max(1, $bucket['reset_at'] - $now);
        jsonError("Too many attempts. Please wait {$wait} seconds and try again.", 429, 'RATE_LIMITED');
    }
}

function recordWalletLedger($userId, $amount, $direction, $entryType, $referenceTable = null, $referenceId = null, $balanceAfter = null, $note = null, $createdBy = null) {
    global $pdo;
    if (!isset($pdo)) {
        return;
    }

    try {
        $ledgerId = generateUUID();
        $stmt = $pdo->prepare('
            INSERT INTO wallet_ledger (id, user_id, amount, direction, entry_type, reference_table, reference_id, balance_after, note, created_by)
            VALUES (:id, :userId, :amount, :direction, :entryType, :referenceTable, :referenceId, :balanceAfter, :note, :createdBy)
        ');
        $stmt->execute([
            'id' => $ledgerId,
            'userId' => $userId,
            'amount' => (int)$amount,
            'direction' => $direction,
            'entryType' => $entryType,
            'referenceTable' => $referenceTable,
            'referenceId' => $referenceId,
            'balanceAfter' => $balanceAfter,
            'note' => $note,
            'createdBy' => $createdBy
        ]);
    } catch (Exception $e) {
        error_log('wallet_ledger insert failed: ' . $e->getMessage());
    }
}

function recordAdminAudit($adminId, $action, $targetTable = null, $targetId = null, $details = []) {
    global $pdo;
    if (!isset($pdo)) {
        return;
    }

    try {
        $auditId = generateUUID();
        $stmt = $pdo->prepare('
            INSERT INTO admin_audit_logs (id, admin_id, action, target_table, target_id, details)
            VALUES (:id, :adminId, :action, :targetTable, :targetId, :details)
        ');
        $stmt->execute([
            'id' => $auditId,
            'adminId' => $adminId,
            'action' => $action,
            'targetTable' => $targetTable,
            'targetId' => $targetId,
            'details' => json_encode($details)
        ]);
    } catch (Exception $e) {
        error_log('admin_audit_logs insert failed: ' . $e->getMessage());
    }
}

// Generate RFC 4122 compliant version 4 UUID
function generateUUID() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

// Generate unique 6-char referral code
function generateReferralCode($pdo) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $stmt = $pdo->prepare('SELECT id FROM users WHERE referral_code = :code');
        $stmt->execute(['code' => $code]);
    } while ($stmt->fetch());
    return $code;
}

/**
 * Compute total wallet balance and split between withdrawable (earned) vs deposit-only funds.
 * All amounts are in paise.
 */
function getUserBalanceBreakdown($pdo, $userId, $lockedBalance = null) {
    if ($lockedBalance === null) {
        $balStmt = $pdo->prepare('SELECT wallet_balance FROM users WHERE id = :id');
        $balStmt->execute(['id' => $userId]);
        $balance = (int)$balStmt->fetchColumn();
    } else {
        $balance = (int)$lockedBalance;
    }

    $rewardStmt = $pdo->prepare('SELECT COALESCE(SUM(reward_amount), 0) FROM ad_watch_log WHERE user_id = :userId');
    $rewardStmt->execute(['userId' => $userId]);
    $totalAdRewards = (int)$rewardStmt->fetchColumn();

    $bonusStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM bonus_claim_requests WHERE user_id = :userId AND status = \'approved\'');
    $bonusStmt->execute(['userId' => $userId]);
    $totalReferralBonuses = (int)$bonusStmt->fetchColumn();

    $totalEarned = $totalAdRewards + $totalReferralBonuses;

    $withStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM withdrawal_requests WHERE user_id = :userId AND status IN (\'pending\', \'completed\')');
    $withStmt->execute(['userId' => $userId]);
    $totalWithdrawnOrPending = (int)$withStmt->fetchColumn();

    $availableEarned = max(0, $totalEarned - $totalWithdrawnOrPending);
    $withdrawableBalance = min($balance, $availableEarned);
    $depositBalance = max(0, $balance - $withdrawableBalance);

    return [
        'balance' => $balance,
        'withdrawableBalance' => $withdrawableBalance,
        'depositBalance' => $depositBalance,
        'totalEarned' => $totalEarned,
        'totalWithdrawnOrPending' => $totalWithdrawnOrPending
    ];
}

/**
 * Trigger a Pusher Channels event via REST API (dependency-free cURL + HMAC-SHA256).
 * Reads PUSHER_APP_ID, PUSHER_KEY, PUSHER_SECRET, PUSHER_CLUSTER from .env.local / environment.
 */
function triggerPusherEvent($channel, $event, $data = []) {
    if (!getenv('PUSHER_APP_ID') && function_exists('loadEnv')) {
        loadEnv();
    }

    $appId = trim((string)getenv('PUSHER_APP_ID'));
    $key = trim((string)getenv('PUSHER_KEY'));
    $secret = trim((string)getenv('PUSHER_SECRET'));
    $cluster = trim((string)(getenv('PUSHER_CLUSTER') ?: 'ap2'));

    if ($appId === '' || $key === '' || $secret === '' || !function_exists('curl_init')) {
        return false;
    }

    $payload = json_encode([
        'name' => $event,
        'channels' => [$channel],
        'data' => json_encode($data)
    ]);

    $params = [
        'auth_key' => $key,
        'auth_timestamp' => (string)time(),
        'auth_version' => '1.0',
        'body_md5' => md5($payload),
    ];
    ksort($params);
    $queryString = http_build_query($params);
    $path = "/apps/{$appId}/events";
    $stringToSign = "POST\n{$path}\n{$queryString}";
    $signature = hash_hmac('sha256', $stringToSign, $secret);

    $url = "https://api-{$cluster}.pusher.com{$path}?{$queryString}&auth_signature={$signature}";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 2,
    ]);
    @curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $httpCode >= 200 && $httpCode < 300;
}

/**
 * Ensure user_notifications table exists (idempotent, once per request).
 */
function ensureUserNotificationsTable(PDO $pdo) {
    static $ensured = false;
    if ($ensured) return;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            type VARCHAR(50) NOT NULL,
            amount BIGINT NULL,
            reason TEXT NULL,
            is_seen TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_unseen (user_id, is_seen, id)
        )
    ");
    $ensured = true;
}

/**
 * Persist a user wallet notification for offline/logged-out delivery and broadcast via Pusher.
 */
function notifyUserWalletEvent(PDO $pdo, int $userId, string $type, array $data = []) {
    if ($userId <= 0) return false;
    $notificationId = 0;
    try {
        ensureUserNotificationsTable($pdo);
        $stmt = $pdo->prepare('INSERT INTO user_notifications (user_id, type, amount, reason) VALUES (:uid, :type, :amount, :reason)');
        $stmt->execute([
            'uid' => $userId,
            'type' => $type,
            'amount' => isset($data['amount']) ? (int)$data['amount'] : null,
            'reason' => isset($data['reason']) && $data['reason'] !== '' ? (string)$data['reason'] : null,
        ]);
        $notificationId = (int)$pdo->lastInsertId();
    } catch (Throwable $e) {
        // Non-fatal: still attempt Pusher broadcast
    }

    $payload = array_merge(['type' => $type], $data);
    if ($notificationId > 0) {
        $payload['notificationId'] = $notificationId;
    }
    return triggerPusherEvent("user-{$userId}", 'wallet-updated', $payload);
}
