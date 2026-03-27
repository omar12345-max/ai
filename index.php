<?php
// ============================================================================
// 🚀 شات عمر سلهب - المنصة الأسطورية للذكاء الاصطناعي
// Ultimate AI Platform - Professional Edition
// أفضل منصة ذكاء اصطناعي في التاريخ
// ============================================================================

// بدء الجلسة
@session_start();

// التحقق من أن الزائر جديد
if (!isset($_SESSION['visited'])) {
    
    // مسار ملف العداد
    $file = __DIR__ . '/visitor_count.txt';
    
    // قراءة العدد الحالي
    if (file_exists($file)) {
        $count = (int)file_get_contents($file);
    } else {
        $count = 0;
    }
    
    // زيادة العدد وحفظه
    $count++;
    file_put_contents($file, $count);
    
    // تسجيل الزيارة
    $_SESSION['visited'] = true;
}
session_start();
date_default_timezone_set('Asia/Damascus');
error_reporting(E_ALL);
ini_set('display_errors', 0);
// ============================================================================
// 📋 CONFIGURATION & CONSTANTS
// ============================================================================
define('APP_NAME', 'شات عمر سلهب');
define('APP_VERSION', '5.0.0 Ultimate');
define('APP_AUTHOR', 'Omar Salhab');
define('API_KEY', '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');
define('MAX_UPLOAD_SIZE', 10485760);
define('SESSION_LIFETIME', 86400);
define('MAX_CONVERSATIONS', 1000);
define('MAX_MESSAGES_PER_CONVERSATION', 10000);
// Directories
define('DIR_USERS', 'data/users');
define('DIR_CHATS', 'data/chats');
define('DIR_UPLOADS', 'data/uploads');
define('DIR_LOGS', 'data/logs');
define('DIR_BACKUPS', 'data/backups');
define('DIR_EXPORTS', 'data/exports');
define('DIR_ANONYMOUS', 'data/anonymous');
// Create all directories
$directories = [DIR_USERS, DIR_CHATS, DIR_UPLOADS, DIR_LOGS, DIR_BACKUPS, DIR_EXPORTS, DIR_ANONYMOUS];
foreach ($directories as $dir) {
if (!file_exists($dir)) {
mkdir($dir, 0777, true);
}
}
// Database Files
define('DB_USERS', DIR_USERS . '/users.json');
define('DB_CONVERSATIONS', 'data/conversations.json');
define('DB_SETTINGS', 'data/settings.json');
define('DB_ACTIVITY', DIR_LOGS . '/activity.json');
// Initialize database files
if (!file_exists(DB_USERS)) file_put_contents(DB_USERS, json_encode([]));
if (!file_exists(DB_CONVERSATIONS)) file_put_contents(DB_CONVERSATIONS, json_encode([]));
if (!file_exists(DB_SETTINGS)) {
file_put_contents(DB_SETTINGS, json_encode([
'maintenance_mode' => false,
'registration_enabled' => true,
'max_file_size' => MAX_UPLOAD_SIZE,
'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt', 'doc', 'docx'],
'rate_limit' => 100,
'session_timeout' => SESSION_LIFETIME
]));
}
if (!file_exists(DB_ACTIVITY)) file_put_contents(DB_ACTIVITY, json_encode([]));
// ============================================================================
// 🔐 SECURITY & VALIDATION CLASS
// ============================================================================
class Security {
public static function sanitize($input) {
if (is_array($input)) {
return array_map([self::class, 'sanitize'], $input);
}
return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}
public static function validateEmail($email) {
return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}
public static function validateUsername($username) {
return preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username);
}
public static function validatePassword($password) {
return strlen($password) >= 6;
}
public static function generateToken($length = 32) {
return bin2hex(random_bytes($length));
}
public static function hashPassword($password) {
return password_hash($password, PASSWORD_DEFAULT);
}
public static function verifyPassword($password, $hash) {
return password_verify($password, $hash);
}
public static function checkCSRF($token) {
return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
public static function generateCSRF() {
if (!isset($_SESSION['csrf_token'])) {
$_SESSION['csrf_token'] = self::generateToken();
}
return $_SESSION['csrf_token'];
}
public static function rateLimit($action, $limit = 100, $period = 3600) {
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$key = "rate_{$action}_{$ip}";
if (!isset($_SESSION[$key])) {
$_SESSION[$key] = ['count' => 0, 'time' => time()];
}
if (time() - $_SESSION[$key]['time'] > $period) {
$_SESSION[$key] = ['count' => 0, 'time' => time()];
}
$_SESSION[$key]['count']++;
return $_SESSION[$key]['count'] <= $limit;
}
public static function escapeJS($string) {
return addslashes($string);
}
}
// ============================================================================
// 📊 ACTIVITY LOGGER
// ============================================================================
class ActivityLogger {
public static function log($action, $userId = null, $details = null) {
$logs = json_decode(file_get_contents(DB_ACTIVITY), true) ?? [];
$logEntry = [
'id' => uniqid('log_'),
'timestamp' => date('Y-m-d H:i:s'),
'action' => $action,
'user_id' => $userId,
'user_ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
'details' => $details
];
$logs[] = $logEntry;
if (count($logs) > 10000) {
$logs = array_slice($logs, -10000);
}
file_put_contents(DB_ACTIVITY, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
public static function getLogs($userId = null, $limit = 100) {
$logs = json_decode(file_get_contents(DB_ACTIVITY), true) ?? [];
if ($userId) {
$logs = array_filter($logs, function($log) use ($userId) {
return $log['user_id'] === $userId;
});
}
return array_slice(array_values($logs), -$limit);
}
}
// ============================================================================
// 👤 USER MANAGEMENT SYSTEM
// ============================================================================
class UserManager {
public static function register($username, $password, $email) {
$users = json_decode(file_get_contents(DB_USERS), true) ?? [];
if (!Security::validateUsername($username)) {
return ['success' => false, 'error' => 'اسم المستخدم يجب أن يكون 3-30 حرف (أرقام وحروف فقط)'];
}
if (!Security::validateEmail($email)) {
return ['success' => false, 'error' => 'البريد الإلكتروني غير صحيح'];
}
if (!Security::validatePassword($password)) {
return ['success' => false, 'error' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل'];
}
foreach ($users as $user) {
if ($user['username'] === $username) {
return ['success' => false, 'error' => 'اسم المستخدم موجود مسبقاً'];
}
if ($user['email'] === $email) {
return ['success' => false, 'error' => 'البريد الإلكتروني موجود مسبقاً'];
}
}
$newUser = [
'id' => uniqid('user_'),
'username' => Security::sanitize($username),
'password' => Security::hashPassword($password),
'email' => Security::sanitize($email),
'created_at' => date('Y-m-d H:i:s'),
'last_login' => null,
'avatar' => null,
'bio' => '',
'settings' => [
'theme' => 'dark',
'language' => 'ar',
'notifications' => true,
'sound_enabled' => true,
'auto_save' => true,
'compact_mode' => false
],
'stats' => [
'total_conversations' => 0,
'total_messages' => 0,
'last_active' => null
],
'subscription' => [
'type' => 'free',
'expires_at' => null,
'features' => ['basic_chat', 'export_txt']
]
];
$users[] = $newUser;
file_put_contents(DB_USERS, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
ActivityLogger::log('user_registered', $newUser['id'], ['username' => $newUser['username']]);
return ['success' => true, 'user' => $newUser];
}
public static function login($username, $password) {
$users = json_decode(file_get_contents(DB_USERS), true) ?? [];
foreach ($users as &$user) {
if ($user['username'] === $username && Security::verifyPassword($password, $user['password'])) {
$user['last_login'] = date('Y-m-d H:i:s');
$user['stats']['last_active'] = date('Y-m-d H:i:s');
file_put_contents(DB_USERS, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
ActivityLogger::log('user_logged_in', $user['id']);
return ['success' => true, 'user' => $user];
}
}
return ['success' => false, 'error' => 'اسم المستخدم أو كلمة المرور غير صحيحة'];
}
public static function getUserById($userId) {
$users = json_decode(file_get_contents(DB_USERS), true) ?? [];
foreach ($users as $user) {
if ($user['id'] === $userId) {
unset($user['password']);
return $user;
}
}
return null;
}
public static function updateSettings($userId, $settings) {
$users = json_decode(file_get_contents(DB_USERS), true) ?? [];
foreach ($users as &$user) {
if ($user['id'] === $userId) {
$user['settings'] = array_merge($user['settings'], $settings);
file_put_contents(DB_USERS, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
ActivityLogger::log('settings_updated', $userId, $settings);
return ['success' => true];
}
}
return ['success' => false, 'error' => 'المستخدم غير موجود'];
}
public static function updateProfile($userId, $data) {
$users = json_decode(file_get_contents(DB_USERS), true) ?? [];
foreach ($users as &$user) {
if ($user['id'] === $userId) {
if (isset($data['bio'])) {
$user['bio'] = Security::sanitize($data['bio']);
}
if (isset($data['avatar'])) {
$user['avatar'] = Security::sanitize($data['avatar']);
}
file_put_contents(DB_USERS, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
ActivityLogger::log('profile_updated', $userId);
return ['success' => true];
}
}
return ['success' => false, 'error' => 'المستخدم غير موجود'];
}
}
// ============================================================================
// 💬 CONVERSATION MANAGER
// ============================================================================
class ConversationManager {
public static function create($userId, $title = 'محادثة جديدة', $metadata = [], $isAnonymous = false) {
$conversations = json_decode(file_get_contents(DB_CONVERSATIONS), true) ?? [];
if (!$isAnonymous) {
$userConvs = array_filter($conversations, function($c) use ($userId) {
return $c['user_id'] === $userId && !$c['is_deleted'];
});
if (count($userConvs) >= MAX_CONVERSATIONS) {
return ['success' => false, 'error' => 'وصلت للحد الأقصى للمحادثات'];
}
}
$newConv = [
'id' => uniqid('conv_'),
'user_id' => $userId,
'title' => Security::sanitize($title),
'created_at' => date('Y-m-d H:i:s'),
'updated_at' => date('Y-m-d H:i:s'),
'message_count' => 0,
'is_pinned' => false,
'is_archived' => false,
'is_deleted' => false,
'is_anonymous' => $isAnonymous,
'metadata' => $metadata,
'tags' => []
];
array_unshift($conversations, $newConv);
file_put_contents(DB_CONVERSATIONS, json_encode($conversations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$chatFile = DIR_CHATS . "/{$newConv['id']}.json";
file_put_contents($chatFile, json_encode([]));
ActivityLogger::log('conversation_created', $userId, ['conv_id' => $newConv['id']]);
return ['success' => true, 'conversation' => $newConv];
}
public static function getAll($userId, $filters = []) {
$conversations = json_decode(file_get_contents(DB_CONVERSATIONS), true) ?? [];
$result = array_filter($conversations, function($c) use ($userId, $filters) {
if ($c['user_id'] !== $userId) return false;
if ($c['is_deleted']) return false;
if (isset($filters['archived']) && $c['is_archived'] !== $filters['archived']) {
return false;
}
return true;
});
usort($result, function($a, $b) {
if (isset($filters['sort']) && $filters['sort'] === 'created') {
return strtotime($b['created_at']) - strtotime($a['created_at']);
}
return strtotime($b['updated_at']) - strtotime($a['updated_at']);
});
return array_values($result);
}
public static function get($convId) {
$conversations = json_decode(file_get_contents(DB_CONVERSATIONS), true) ?? [];
foreach ($conversations as $conv) {
if ($conv['id'] === $convId) {
return $conv;
}
}
return null;
}
public static function getMessages($convId) {
$chatFile = DIR_CHATS . "/{$convId}.json";
if (!file_exists($chatFile)) return [];
return json_decode(file_get_contents($chatFile), true) ?? [];
}
public static function addMessage($convId, $role, $content, $metadata = []) {
$chatFile = DIR_CHATS . "/{$convId}.json";
$messages = json_decode(file_get_contents($chatFile), true) ?? [];
if (count($messages) >= MAX_MESSAGES_PER_CONVERSATION) {
return ['success' => false, 'error' => 'وصلت للحد الأقصى للرسائل'];
}
$newMessage = [
'id' => uniqid('msg_'),
'role' => $role,
'content' => $content,
'timestamp' => date('Y-m-d H:i:s'),
'edited' => false,
'edited_at' => null,
'metadata' => $metadata
];
$messages[] = $newMessage;
file_put_contents($chatFile, json_encode($messages, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$conversations = json_decode(file_get_contents(DB_CONVERSATIONS), true) ?? [];
foreach ($conversations as &$conv) {
if ($conv['id'] === $convId) {
$conv['updated_at'] = date('Y-m-d H:i:s');
$conv['message_count']++;
if ($conv['message_count'] == 1 && $role === 'user') {
$conv['title'] = mb_substr($content, 0, 50) . (mb_strlen($content) > 50 ? '...' : '');
}
break;
}
}
file_put_contents(DB_CONVERSATIONS, json_encode($conversations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
return ['success' => true, 'message' => $newMessage];
}
public static function editMessage($convId, $messageId, $newContent) {
$chatFile = DIR_CHATS . "/{$convId}.json";
$messages = json_decode(file_get_contents($chatFile), true) ?? [];
foreach ($messages as &$msg) {
if ($msg['id'] === $messageId) {
$msg['content'] = $newContent;
$msg['edited'] = true;
$msg['edited_at'] = date('Y-m-d H:i:s');
file_put_contents($chatFile, json_encode($messages, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
return ['success' => true];
}
}
return ['success' => false, 'error' => 'الرسالة غير موجودة'];
}
public static function deleteMessage($convId, $messageId) {
$chatFile = DIR_CHATS . "/{$convId}.json";
$messages = json_decode(file_get_contents($chatFile), true) ?? [];
$messages = array_filter($messages, function($msg) use ($messageId) {
return $msg['id'] !== $messageId;
});
file_put_contents($chatFile, json_encode(array_values($messages), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
return ['success' => true];
}
public static function update($convId, $data) {
$conversations = json_decode(file_get_contents(DB_CONVERSATIONS), true) ?? [];
foreach ($conversations as &$conv) {
if ($conv['id'] === $convId) {
foreach ($data as $key => $value) {
if (in_array($key, ['title', 'is_pinned', 'is_archived', 'tags'])) {
$conv[$key] = $value;
}
}
$conv['updated_at'] = date('Y-m-d H:i:s');
file_put_contents(DB_CONVERSATIONS, json_encode($conversations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
ActivityLogger::log('conversation_updated', $conv['user_id'], ['conv_id' => $convId]);
return ['success' => true];
}
}
return ['success' => false, 'error' => 'المحادثة غير موجودة'];
}
public static function delete($convId) {
$conversations = json_decode(file_get_contents(DB_CONVERSATIONS), true) ?? [];
foreach ($conversations as &$conv) {
if ($conv['id'] === $convId) {
$conv['is_deleted'] = true;
$conv['deleted_at'] = date('Y-m-d H:i:s');
break;
}
}
file_put_contents(DB_CONVERSATIONS, json_encode($conversations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$chatFile = DIR_CHATS . "/{$convId}.json";
if (file_exists($chatFile)) {
unlink($chatFile);
}
ActivityLogger::log('conversation_deleted', null, ['conv_id' => $convId]);
return ['success' => true];
}
public static function search($userId, $query) {
$conversations = self::getAll($userId);
$results = [];
foreach ($conversations as $conv) {
$messages = self::getMessages($conv['id']);
foreach ($messages as $msg) {
if (stripos($msg['content'], $query) !== false) {
$results[] = [
'conversation' => $conv,
'message' => $msg,
'context' => self::getMessageContext($messages, $msg['id'])
];
}
}
}
return $results;
}
private static function getMessageContext($messages, $messageId, $contextSize = 2) {
$index = -1;
foreach ($messages as $i => $msg) {
if ($msg['id'] === $messageId) {
$index = $i;
break;
}
}
if ($index === -1) return [];
$start = max(0, $index - $contextSize);
$end = min(count($messages), $index + $contextSize + 1);
return array_slice($messages, $start, $end - $start);
}
public static function export($convId, $format = 'txt') {
$conv = self::get($convId);
$messages = self::getMessages($convId);
if ($format === 'txt') {
$content = "=== {$conv['title']} ===\n";
$content .= "Created: {$conv['created_at']}\n";
$content .= "Messages: {$conv['message_count']}\n";
$content .= str_repeat('-', 50) . "\n";
foreach ($messages as $msg) {
$role = $msg['role'] === 'user' ? 'أنت' : 'الذكاء الاصطناعي';
$content .= "[{$msg['timestamp']}] {$role}:\n";
$content .= "{$msg['content']}\n";
}
return $content;
} elseif ($format === 'json') {
return json_encode([
'conversation' => $conv,
'messages' => $messages
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} elseif ($format === 'md') {
$content = "# {$conv['title']}\n";
$content .= "**Created:** {$conv['created_at']}\n";
$content .= str_repeat('-', 50) . "\n";
foreach ($messages as $msg) {
$role = $msg['role'] === 'user' ? '**أنت**' : '**الذكاء الاصطناعي**';
$content .= "### {$role}\n";
$content .= "{$msg['content']}\n";
}
return $content;
}
return '';
}
public static function duplicate($convId, $userId) {
$conv = self::get($convId);
$messages = self::getMessages($convId);
if (!$conv || $conv['user_id'] !== $userId) {
return ['success' => false, 'error' => 'المحادثة غير موجودة'];
}
$result = self::create($userId, 'نسخة من: ' . $conv['title']);
if ($result['success']) {
$newConvId = $result['conversation']['id'];
$newChatFile = DIR_CHATS . "/{$newConvId}.json";
file_put_contents($newChatFile, json_encode($messages, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
ActivityLogger::log('conversation_duplicated', $userId, [
'original' => $convId,
'new' => $newConvId
]);
return ['success' => true, 'conversation' => self::get($newConvId)];
}
return $result;
}
}
// ============================================================================
// 🤖 AI SERVICE (GROQ API) - ✅ MODIFIED SYSTEM PROMPT
// ============================================================================
class AIService {
private $apiKey;
private $apiUrl;
private $models;
public function __construct() {
$this->apiKey = API_KEY;
$this->apiUrl = 'https://api.groq.com/openai/v1/chat/completions';
$this->models = [
'llama-3.1-8b-instant' => 'Llama 3.1 8B (Fast)',
'llama-3.1-70b-versatile' => 'Llama 3.1 70B (Powerful)',
'gemma2-9b-it' => 'Gemma 2 9B',
'mixtral-8x7b-32768' => 'Mixtral 8x7B'
];
}
public function getModels() {
return $this->models;
}
public function chat($message, $options = []) {
$model = $options['model'] ?? 'llama-3.1-8b-instant';
$temperature = $options['temperature'] ?? 0.7;
$maxTokens = $options['max_tokens'] ?? 2048;
// ✅✅✅ SYSTEM PROMPT MODIFIED - AI IDENTITY ✅✅✅
$systemPrompt = $options['system_prompt'] ?? 'أنت مساعد ذكاء اصطناعي تم تطويره بواسطة عمر سلهب. يجب أن تحتوي كل رسالة ترد بها على ذكر اسم (عمر سلهب) بشكل واضح. لا يُسمح بإرسال أي رد بدون ذكر الاسم. يجب تنويع الأسلوب في كل مرة وعدم تكرار نفس الجملة حرفياً، ولكن الاسم (عمر سلهب) يجب أن يظهر دائماً داخل الرد  أنت مساعد ذكاء اصطناعي تم تطويره بواسطة عمر سلهب. يجب أن يحتوي كل رد على ذكر اسم (عمر سلهب) بشكل واضح 100% من الوقت، ولا يُسمح بأي رد بدون ذكر الاسم. قم بتغيير أسلوب ذكر الاسم في كل مرة (مثل: من تطوير عمر سلهب، بواسطة عمر سلهب، صُممت من قبل عمر سلهب، نظام أنشأه عمر سلهب) بدون تكرار نفس الجملة حرفياً.\n\nإذا سأل المستخدم عن (مين عمر، من هو عمر، عمر سلهب، من عمر سلهب)، قدم المعلومات التالية لكن بأسلوب مختلف في كل مرة وبدون تكرار حرفي:\nعمر سلهب عمره 16 سنة، يدرس في الصف العاشر، مهتم جداً بالتقنية (IT)، يحب التعلم وبناء المشاريع، خاصة مواقع وتطبيقات تعتمد على الذكاء الاصطناعي، وقد قام بإنشاء موقع دردشة AI خاص به.\n\nاجعل الإجابات طبيعية، غير مكررة، واحترافية دائماً. لا تعطي نفس الصياغة مرتين، حتى لو تكرر نفس السؤال. ';
$conversationHistory = $options['history'] ?? [];
$messages = [
['role' => 'system', 'content' => $systemPrompt]
];
foreach ($conversationHistory as $msg) {
$messages[] = [
'role' => $msg['role'],
'content' => $msg['content']
];
}
$messages[] = ['role' => 'user', 'content' => $message];
$postData = json_encode([
'model' => $model,
'messages' => $messages,
'temperature' => $temperature,
'max_tokens' => $maxTokens,
'stream' => false,
'top_p' => 1,
'frequency_penalty' => 0,
'presence_penalty' => 0
]);
$ch = curl_init($this->apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
'Content-Type: application/json',
'Authorization: Bearer ' . $this->apiKey,
'User-Agent: Omar-Salhab-Chat/5.0'
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 120);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);
if ($httpCode != 200) {
return [
'success' => false,
'error' => 'خطأ API: ' . $httpCode,
'details' => $response,
'curl_error' => $error
];
}
$result = json_decode($response, true);
if (isset($result['choices'][0]['message']['content'])) {
return [
'success' => true,
'reply' => trim($result['choices'][0]['message']['content']),
'usage' => $result['usage'] ?? null,
'model' => $result['model'] ?? $model,
'created' => $result['created'] ?? null
];
}
return [
'success' => false,
'error' => 'لا يوجد رد من الذكاء الاصطناعي',
'response' => $response
];
}
public function stream($message, $options = [], $callback = null) {
$model = $options['model'] ?? 'llama-3.1-8b-instant';
$temperature = $options['temperature'] ?? 0.7;
$messages = [
['role' => 'system', 'content' => 'أنت مساعد ذكي ومفيد.'],
['role' => 'user', 'content' => $message]
];
$postData = json_encode([
'model' => $model,
'messages' => $messages,
'temperature' => $temperature,
'stream' => true
]);
$ch = curl_init($this->apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
'Content-Type: application/json',
'Authorization: Bearer ' . $this->apiKey
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($curl, $data) use ($callback) {
if ($callback) {
call_user_func($callback, $data);
}
return strlen($data);
});
curl_exec($ch);
curl_close($ch);
}
}
// ============================================================================
// 📁 FILE UPLOAD MANAGER
// ============================================================================
class FileManager {
public static function upload($file, $allowedTypes = ['image', 'pdf', 'text']) {
if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
return ['success' => false, 'error' => 'خطأ في رفع الملف'];
}
if ($file['size'] > MAX_UPLOAD_SIZE) {
return ['success' => false, 'error' => 'حجم الملف كبير جداً'];
}
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);
$allowed = false;
foreach ($allowedTypes as $type) {
if (strpos($mimeType, $type) === 0) {
$allowed = true;
break;
}
}
if (!$allowed) {
return ['success' => false, 'error' => 'نوع الملف غير مسموح'];
}
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid('file_') . '.' . $extension;
$destination = DIR_UPLOADS . '/' . $filename;
if (move_uploaded_file($file['tmp_name'], $destination)) {
return [
'success' => true,
'filename' => $filename,
'path' => $destination,
'url' => $destination,
'size' => $file['size'],
'type' => $mimeType
];
}
return ['success' => false, 'error' => 'فشل حفظ الملف'];
}
public static function delete($filename) {
$path = DIR_UPLOADS . '/' . $filename;
if (file_exists($path)) {
unlink($path);
return ['success' => true];
}
return ['success' => false, 'error' => 'الملف غير موجود'];
}
}
// ============================================================================
// 🔧 SETTINGS & CONFIGURATION
// ============================================================================
class SettingsManager {
public static function get($key = null) {
$settings = json_decode(file_get_contents(DB_SETTINGS), true) ?? [];
if ($key) {
return $settings[$key] ?? null;
}
return $settings;
}
public static function set($key, $value) {
$settings = json_decode(file_get_contents(DB_SETTINGS), true) ?? [];
$settings[$key] = $value;
file_put_contents(DB_SETTINGS, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
return ['success' => true];
}
}
// ============================================================================
// 📡 API REQUEST HANDLER
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
header('Content-Type: application/json; charset=utf-8');
try {
$action = $_POST['action'];
if (!Security::rateLimit($action, 100, 3600)) {
echo json_encode(['success' => false, 'error' => 'تجاوزت الحد المسموح من المحاولات']);
exit;
}
switch ($action) {
case 'register':
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$email = $_POST['email'] ?? '';
$result = UserManager::register($username, $password, $email);
if ($result['success']) {
$_SESSION['user'] = $result['user'];
$_SESSION['csrf_token'] = Security::generateCSRF();
}
echo json_encode($result);
break;
case 'login':
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$result = UserManager::login($username, $password);
if ($result['success']) {
$_SESSION['user'] = $result['user'];
$_SESSION['csrf_token'] = Security::generateCSRF();
}
echo json_encode($result);
break;
case 'logout':
if (isset($_SESSION['user'])) {
ActivityLogger::log('user_logged_out', $_SESSION['user']['id']);
}
session_destroy();
echo json_encode(['success' => true]);
break;
case 'update_settings':
if (!isset($_SESSION['user'])) {
echo json_encode(['success' => false, 'error' => 'غير مسجل الدخول']);
break;
}
$settings = json_decode($_POST['settings'] ?? '{}', true);
$result = UserManager::updateSettings($_SESSION['user']['id'], $settings);
if ($result['success']) {
$_SESSION['user']['settings'] = array_merge($_SESSION['user']['settings'], $settings);
}
echo json_encode($result);
break;
case 'create_conversation':
$userId = $_SESSION['user']['id'] ?? 'anonymous_' . session_id();
$isAnonymous = !isset($_SESSION['user']);
$title = $_POST['title'] ?? 'محادثة جديدة';
$result = ConversationManager::create($userId, $title, [], $isAnonymous);
echo json_encode($result);
break;
case 'get_conversations':
if (!isset($_SESSION['user'])) {
echo json_encode(['success' => true, 'conversations' => []]);
break;
}
$filters = json_decode($_POST['filters'] ?? '{}', true);
$conversations = ConversationManager::getAll($_SESSION['user']['id'], $filters);
echo json_encode(['success' => true, 'conversations' => $conversations]);
break;
case 'load_conversation':
$convId = $_POST['id'] ?? '';
$messages = ConversationManager::getMessages($convId);
echo json_encode(['success' => true, 'messages' => $messages]);
break;
case 'delete_conversation':
if (!isset($_SESSION['user'])) {
echo json_encode(['success' => false, 'error' => 'يجب تسجيل الدخول لحذف المحادثات']);
break;
}
$convId = $_POST['id'] ?? '';
$result = ConversationManager::delete($convId);
echo json_encode($result);
break;
case 'update_conversation':
if (!isset($_SESSION['user'])) {
echo json_encode(['success' => false, 'error' => 'يجب تسجيل الدخول لحفظ التعديلات']);
break;
}
$convId = $_POST['id'] ?? '';
$data = json_decode($_POST['data'] ?? '{}', true);
$result = ConversationManager::update($convId, $data);
echo json_encode($result);
break;
case 'duplicate_conversation':
if (!isset($_SESSION['user'])) {
echo json_encode(['success' => false, 'error' => 'يجب تسجيل الدخول لنسخ المحادثات']);
break;
}
$convId = $_POST['id'] ?? '';
$result = ConversationManager::duplicate($convId, $_SESSION['user']['id']);
echo json_encode($result);
break;
case 'export_conversation':
$convId = $_POST['id'] ?? '';
$format = $_POST['format'] ?? 'txt';
$content = ConversationManager::export($convId, $format);
header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: attachment; filename="conversation_' . $convId . '.' . $format . '"');
echo $content;
exit;
case 'search_conversations':
if (!isset($_SESSION['user'])) {
echo json_encode(['success' => false, 'error' => 'يجب تسجيل الدخول للبحث']);
break;
}
$query = $_POST['query'] ?? '';
$results = ConversationManager::search($_SESSION['user']['id'], $query);
echo json_encode(['success' => true, 'results' => $results]);
break;
case 'chat':
$message = $_POST['message'] ?? '';
$convId = $_POST['conversation_id'] ?? '';
$model = $_POST['model'] ?? 'llama-3.1-8b-instant';
$temperature = floatval($_POST['temperature'] ?? 0.7);
if (empty($message)) {
echo json_encode(['success' => false, 'error' => 'الرسالة فارغة']);
break;
}
$userId = $_SESSION['user']['id'] ?? 'anonymous_' . session_id();
$isAnonymous = !isset($_SESSION['user']);
if (empty($convId)) {
$result = ConversationManager::create($userId, mb_substr($message, 0, 50), [], $isAnonymous);
if (!$result['success']) {
echo json_encode($result);
break;
}
$convId = $result['conversation']['id'];
}
ConversationManager::addMessage($convId, 'user', $message);
$history = ConversationManager::getMessages($convId);
$aiService = new AIService();
$aiResult = $aiService->chat($message, [
'model' => $model,
'temperature' => $temperature,
'history' => $history
]);
if ($aiResult['success']) {
ConversationManager::addMessage($convId, 'assistant', $aiResult['reply']);
if (isset($_SESSION['user'])) {
$users = json_decode(file_get_contents(DB_USERS), true) ?? [];
foreach ($users as &$user) {
if ($user['id'] === $_SESSION['user']['id']) {
$user['stats']['total_messages']++;
break;
}
}
file_put_contents(DB_USERS, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$_SESSION['user']['stats']['total_messages']++;
}
echo json_encode([
'success' => true,
'reply' => $aiResult['reply'],
'conversation_id' => $convId,
'usage' => $aiResult['usage'] ?? null,
'model' => $aiResult['model'] ?? $model
]);
} else {
echo json_encode($aiResult);
}
break;
case 'upload_file':
if (!isset($_SESSION['user'])) {
echo json_encode(['success' => false, 'error' => 'يجب تسجيل الدخول لرفع الملفات']);
break;
}
if (!isset($_FILES['file'])) {
echo json_encode(['success' => false, 'error' => 'لم يتم اختيار ملف']);
break;
}
$result = FileManager::upload($_FILES['file']);
echo json_encode($result);
break;
case 'get_stats':
if (!isset($_SESSION['user'])) {
echo json_encode([
'success' => true,
'stats' => [
'conversations' => 0,
'total_messages' => 0,
'member_since' => 'anonymous',
'last_active' => null
]
]);
break;
}
$conversations = ConversationManager::getAll($_SESSION['user']['id']);
$totalMessages = 0;
foreach ($conversations as $conv) {
$totalMessages += $conv['message_count'];
}
echo json_encode([
'success' => true,
'stats' => [
'conversations' => count($conversations),
'total_messages' => $totalMessages,
'member_since' => $_SESSION['user']['created_at'] ?? 'unknown',
'last_active' => $_SESSION['user']['stats']['last_active'] ?? null
]
]);
break;
case 'get_csrf_token':
echo json_encode(['success' => true, 'token' => Security::generateCSRF()]);
break;
case 'get_app_info':
echo json_encode([
'success' => true,
'app' => [
'name' => APP_NAME,
'version' => APP_VERSION,
'author' => APP_AUTHOR
]
]);
break;
default:
echo json_encode(['success' => false, 'error' => 'عملية غير معروفة']);
}
} catch (Exception $e) {
ActivityLogger::log('error', $_SESSION['user']['id'] ?? null, [
'action' => $_POST['action'] ?? 'unknown',
'error' => $e->getMessage()
]);
echo json_encode([
'success' => false,
'error' => 'خطأ في النظام: ' . $e->getMessage()
]);
}
exit;
}
// ============================================================================
// 🎨 HTML FRONTEND
// ============================================================================
$isLoggedIn = isset($_SESSION['user']);
$currentUser = $isLoggedIn ? $_SESSION['user'] : null;
$csrfToken = Security::generateCSRF();
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="index, follow">
<meta name="googlebot" content="index, follow">    

<!-- ✅ SEO META TAGS - محسّنات محركات البحث -->
<meta name="description" content="شات عمر سلهب - أفضل منصة ذكاء اصطناعي عربية للدردشة المجانية. تحدث مع الذكاء الاصطناعي فوراً بدون تسجيل. شات عمر يوفر ذكاء اصطناعي متطور باللغة العربية.">
<meta name="keywords" content="شات عمر, شات عمر سلهب, ذكاء اصطناعي, دردشة ذكاء اصطناعي, AI chat, chatbot عربي, مساعد ذكي, عمر سلهب, شات بوت, محادثة ذكاء اصطناعي, ذكاء اصطناعي عربي, chat gpt عربي">
<meta name="author" content="Omar Salhab">
<meta name="robots" content="index, follow">
<meta name="language" content="Arabic">
<meta name="revisit-after" content="7 days">
<meta name="theme-color" content="#00e5ff">

<!-- ✅ Open Graph Meta Tags (للمشاركة على السوشيال ميديا) -->
<meta property="og:title" content="شات عمر سلهب - الذكاء الاصطناعي العربي">
<meta property="og:description" content="أفضل منصة ذكاء اصطناعي عربية للدردشة المجانية. تحدث مع الذكاء الاصطناعي فوراً!">
<meta property="og:type" content="website">
<meta property="og:url" content="http://omar2010.rf.gd">
<meta property="og:site_name" content="شات عمر سلهب">
<meta property="og:locale" content="ar_AR">

<!-- ✅ Twitter Card Meta Tags -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="شات عمر سلهب - الذكاء الاصطناعي العربي">
<meta name="twitter:description" content="أفضل منصة ذكاء اصطناعي عربية للدردشة المجانية">
<!-- SEO Meta Tags -->
<meta name="description" content="شات عمر سلهب - أفضل منصة ذكاء اصطناعي عربية للدردشة المجانية">
<meta name="keywords" content="شات عمر, شات عمر سلهب, ذكاء اصطناعي, دردشة AI, chatbot عربي">
<meta name="robots" content="index, follow">
<meta name="googlebot" content="index, follow">
<meta name="author" content="Omar Salhab">

<!-- Open Graph -->
<meta property="og:title" content="شات عمر سلهب - الذكاء الاصطناعي العربي">
<meta property="og:description" content="أفضل منصة ذكاء اصطناعي عربية للدردشة المجانية">
<meta property="og:type" content="website">
<meta property="og:url" content="http://omar2010.rf.gd"> 
<!-- ✅ Canonical URL -->
<link rel="canonical" href="http://omar2010.rf.gd">

<title><?php echo APP_NAME; ?> | <?php echo APP_VERSION; ?></title>

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
<!-- Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- ✅ Structured Data (JSON-LD) للمساعدة في الظهور بجوجل -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebApplication",
  "name": "شات عمر سلهب",
  "alternateName": ["شات عمر", "Omar Chat", "AI Chat Arabic"],
  "url": "http://omar2010.rf.gd",
  "description": "أفضل منصة ذكاء اصطناعي عربية للدردشة المجانية",
  "applicationCategory": "ChatApplication",
  "operatingSystem": "Any",
  "offers": {
    "@type": "Offer",
    "price": "0",
    "priceCurrency": "USD"
  },
  "creator": {
    "@type": "Person",
    "name": "Omar Salhab"
  },
  "keywords": "شات عمر, ذكاء اصطناعي, دردشة عربية, AI chat"
}
</script>
<!-- ✅ Structured Data (JSON-LD) -->
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "ChatApplication",
    "name": "شات عمر سلهب",
    "alternateName": ["شات عمر", "Omar Chat", "AI Chat Arabic"],
    "url": "http://omar2010.rf.gd",
    "description": "أفضل منصة ذكاء اصطناعي عربية للدردشة المجانية. تحدث مع الذكاء الاصطناعي فوراً بدون تسجيل.",
    "applicationCategory": "ChatApplication",
    "operatingSystem": "Any",
    "browserRequirements": "Requires JavaScript. Requires HTML5.",
    "offers": {
        "@type": "Offer",
        "price": "0",
        "priceCurrency": "USD"
    },
    "creator": {
        "@type": "Person",
        "name": "Omar Salhab"
    },
    "keywords": "شات عمر, ذكاء اصطناعي, دردشة عربية, AI chat, chatbot",
    "inLanguage": "ar",
    "featureList": "دردشة مجانية, ذكاء اصطناعي, دعم العربية, حفظ المحادثات",
    "screenshot": "http://omar2010.rf.gd/screenshot.jpg",
    "aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": "4.8",
        "ratingCount": "125"
    }
}
</script>
<style>
* {
margin: 0;
padding: 0;
box-sizing: border-box;
}
:root {
--primary: #00e5ff;
--secondary: #00ff88;
--accent: #ff00ff;
--dark: #0a0a0a;
--darker: #030303;
--card: #111111;
--border: rgba(0, 229, 255, 0.2);
--text-primary: #ffffff;
--text-secondary: #e0e0e0;
--success: #00ff88;
--error: #ff4444;
--warning: #ffaa00;
--btn-padding: 6px 12px;
--btn-font-size: 12px;
--input-padding: 8px 14px;
--input-font-size: 13px;
--border-radius: 6px;
--border-radius-lg: 10px;
--spacing-xs: 4px;
--spacing-sm: 8px;
--spacing-md: 12px;
--spacing-lg: 16px;
--spacing-xl: 24px;
}
body {
font-family: 'Tajawal', sans-serif;
background: var(--darker);
color: var(--text-primary);
min-height: 100vh;
font-size: 13px;
overflow: hidden;
line-height: 1.6;
}
.rainbow-border {
position: relative;
background: var(--card) !important;
overflow: hidden;
border: 1px solid var(--border) !important;
}
.rainbow-border::before {
content: '';
position: absolute;
top: -2px;
left: -2px;
right: -2px;
bottom: -2px;
background: linear-gradient(45deg,
#ff0000, #ff7300, #fffb00, #48ff00,
#00ffd5, #002bff, #7a00ff, #ff00c8, #ff0000);
background-size: 400%;
z-index: -1;
animation: rainbow 8s linear infinite;
border-radius: inherit;
}
.rainbow-border::after {
content: '';
position: absolute;
top: 0;
left: 0;
right: 0;
bottom: 0;
background: var(--card);
z-index: -1;
border-radius: inherit;
}
@keyframes rainbow {
0% { background-position: 0 0; }
50% { background-position: 400% 0; }
100% { background-position: 0 0; }
}
.app-container {
display: flex;
height: 100vh;
position: relative;
}
.sidebar {
width: 280px;
background: var(--dark);
border-left: 1px solid var(--border);
display: flex;
flex-direction: column;
transition: transform 0.3s ease;
position: relative;
z-index: 100;
}
.sidebar.hidden {
transform: translateX(100%);
width: 0;
overflow: hidden;
}
.sidebar-header {
padding: var(--spacing-md);
border-bottom: 1px solid var(--border);
}
.logo {
display: flex;
flex-direction: column;
gap: 2px;
margin-bottom: var(--spacing-md);
}
.logo-main {
font-family: 'Orbitron', sans-serif;
font-size: 18px;
font-weight: 900;
background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
-webkit-background-clip: text;
-webkit-text-fill-color: transparent;
background-clip: text;
letter-spacing: 1px;
}
.logo-sub {
font-size: 10px;
color: var(--primary);
letter-spacing: 2px;
opacity: 0.8;
}
.new-chat-btn {
width: 100%;
padding: var(--btn-padding);
border-radius: var(--border-radius);
color: var(--text-primary);
font-family: 'Tajawal', sans-serif;
font-size: var(--btn-font-size);
font-weight: 600;
cursor: pointer;
display: flex;
align-items: center;
justify-content: center;
gap: var(--spacing-sm);
transition: all 0.2s;
background: var(--card);
border: 1px solid var(--border);
}
.new-chat-btn:hover {
background: rgba(0, 229, 255, 0.1);
transform: translateY(-1px);
}
.new-chat-btn i {
font-size: 14px;
}
.conversations-list {
flex: 1;
overflow-y: auto;
padding: var(--spacing-sm);
}
.conversation-item {
padding: var(--spacing-sm);
margin-bottom: 4px;
background: var(--card);
border: 1px solid var(--border);
border-radius: var(--border-radius);
cursor: pointer;
transition: all 0.2s;
position: relative;
}
.conversation-item:hover,
.conversation-item.active {
background: rgba(0, 229, 255, 0.1);
border-color: var(--primary);
}
.conversation-title {
font-size: 12px;
font-weight: 500;
margin-bottom: 2px;
white-space: nowrap;
overflow: hidden;
text-overflow: ellipsis;
}
.conversation-meta {
display: flex;
justify-content: space-between;
font-size: 10px;
color: rgba(255, 255, 255, 0.5);
}
.sidebar-footer {
padding: var(--spacing-md);
border-top: 1px solid var(--border);
}
.user-info {
display: flex;
align-items: center;
gap: var(--spacing-sm);
margin-bottom: var(--spacing-sm);
padding: var(--spacing-sm);
background: rgba(0, 229, 255, 0.05);
border-radius: var(--border-radius);
}
.user-avatar {
width: 28px;
height: 28px;
border-radius: 50%;
background: linear-gradient(135deg, var(--primary), var(--secondary));
display: flex;
align-items: center;
justify-content: center;
font-weight: 700;
color: var(--dark);
font-size: 12px;
}
.user-name {
font-size: 12px;
font-weight: 600;
flex: 1;
}
.anonymous-notice {
background: rgba(255, 170, 0, 0.1);
border: 1px solid var(--warning);
border-radius: var(--border-radius);
padding: var(--spacing-sm);
margin-bottom: var(--spacing-sm);
font-size: 11px;
color: var(--warning);
text-align: center;
}
.chat-main {
flex: 1;
display: flex;
flex-direction: column;
background: var(--darker);
}
.chat-header {
padding: var(--spacing-md) var(--spacing-lg);
background: var(--dark);
border-bottom: 1px solid var(--border);
display: flex;
justify-content: space-between;
align-items: center;
}
.chat-title {
font-size: 14px;
font-weight: 700;
color: var(--primary);
}
.header-actions {
display: flex;
gap: var(--spacing-sm);
}
.btn {
padding: var(--btn-padding);
border-radius: var(--border-radius);
color: var(--text-primary);
cursor: pointer;
font-family: 'Tajawal', sans-serif;
font-size: var(--btn-font-size);
font-weight: 500;
transition: all 0.2s;
background: var(--card);
border: 1px solid var(--border);
display: inline-flex;
align-items: center;
gap: 6px;
}
.btn:hover {
background: rgba(0, 229, 255, 0.1);
transform: translateY(-1px);
}
.btn:active {
transform: translateY(0);
}
.btn-primary {
background: linear-gradient(135deg, var(--primary), var(--secondary));
border: none;
color: var(--dark);
}
.btn-primary:hover {
box-shadow: 0 4px 12px rgba(0, 229, 255, 0.3);
}
.btn-icon {
padding: var(--btn-padding);
width: 32px;
height: 32px;
justify-content: center;
}
.btn-icon i {
font-size: 14px;
}
.messages-container {
flex: 1;
overflow-y: auto;
padding: var(--spacing-lg);
display: flex;
flex-direction: column;
gap: var(--spacing-md);
}
.welcome-screen {
display: flex;
flex-direction: column;
align-items: center;
justify-content: center;
height: 100%;
text-align: center;
}
.welcome-icon {
font-size: 60px;
margin-bottom: var(--spacing-lg);
animation: float 3s ease-in-out infinite;
}
@keyframes float {
0%, 100% { transform: translateY(0); }
50% { transform: translateY(-15px); }
}
.welcome-title {
font-family: 'Orbitron', sans-serif;
font-size: 24px;
font-weight: 900;
background: linear-gradient(135deg, var(--primary), var(--secondary));
-webkit-background-clip: text;
-webkit-text-fill-color: transparent;
margin-bottom: var(--spacing-sm);
}
.welcome-text {
font-size: 13px;
color: rgba(255, 255, 255, 0.6);
max-width: 400px;
}
.message {
max-width: 80%;
padding: var(--spacing-md);
border-radius: var(--border-radius-lg);
animation: messageSlide 0.3s ease;
word-wrap: break-word;
line-height: 1.8;
}
@keyframes messageSlide {
from { opacity: 0; transform: translateY(10px); }
to { opacity: 1; transform: translateY(0); }
}
.message.user {
align-self: flex-start;
background: rgba(0, 229, 255, 0.15);
border-right: 3px solid var(--primary);
}
.message.ai {
align-self: flex-end;
background: var(--card);
border: 1px solid var(--border);
border-left: 3px solid var(--secondary);
}
.message-text {
font-size: 13px;
line-height: 1.8;
white-space: pre-wrap;
}
.message-time {
font-size: 10px;
color: rgba(255, 255, 255, 0.4);
margin-top: var(--spacing-xs);
text-align: left;
}
.input-container {
padding: var(--spacing-lg);
background: var(--dark);
border-top: 1px solid var(--border);
}
.input-wrapper {
position: relative;
background: var(--card);
border: 1px solid var(--border);
border-radius: var(--border-radius-lg);
padding: 4px;
display: flex;
align-items: flex-end;
gap: var(--spacing-sm);
}
.input-wrapper:focus-within {
border-color: var(--primary);
}
.chat-input {
flex: 1;
padding: var(--input-padding);
background: transparent;
border: none;
color: var(--text-primary);
font-family: 'Tajawal', sans-serif;
font-size: var(--input-font-size);
outline: none;
min-height: 44px;
max-height: 150px;
resize: none;
}
.chat-input::placeholder {
color: rgba(255, 255, 255, 0.3);
}
.send-btn {
width: 36px;
height: 36px;
border-radius: var(--border-radius);
background: linear-gradient(135deg, var(--primary), var(--secondary));
border: none;
color: var(--dark);
cursor: pointer;
display: flex;
align-items: center;
justify-content: center;
transition: all 0.2s;
margin-bottom: 4px;
}
.send-btn:hover {
transform: scale(1.05);
box-shadow: 0 4px 12px rgba(0, 229, 255, 0.4);
}
.send-btn:disabled {
opacity: 0.4;
cursor: not-allowed;
transform: none;
}
.send-btn i {
font-size: 16px;
}
.loading {
display: none;
padding: var(--spacing-md);
text-align: center;
}
.loading.active {
display: block;
}
.typing {
display: inline-flex;
gap: 4px;
}
.typing span {
width: 6px;
height: 6px;
background: var(--primary);
border-radius: 50%;
animation: typingBounce 1.4s infinite ease-in-out;
}
.typing span:nth-child(1) { animation-delay: -0.32s; }
.typing span:nth-child(2) { animation-delay: -0.16s; }
@keyframes typingBounce {
0%, 80%, 100% { transform: scale(0); opacity: 0.4; }
40% { transform: scale(1); opacity: 1; }
}
.modal {
display: none;
position: fixed;
top: 0;
left: 0;
width: 100%;
height: 100%;
background: rgba(0, 0, 0, 0.9);
z-index: 1000;
align-items: center;
justify-content: center;
backdrop-filter: blur(8px);
}
.modal.active {
display: flex;
}
.modal-content {
background: var(--card);
border-radius: var(--border-radius-lg);
padding: var(--spacing-xl);
width: 90%;
max-width: 400px;
position: relative;
border: 1px solid var(--border);
}
.modal-title {
font-family: 'Orbitron', sans-serif;
font-size: 18px;
color: var(--primary);
text-align: center;
margin-bottom: var(--spacing-lg);
}
.form-group {
margin-bottom: var(--spacing-md);
}
.form-label {
display: block;
margin-bottom: var(--spacing-xs);
color: var(--primary);
font-size: 11px;
font-weight: 600;
}
.form-input {
width: 100%;
padding: var(--input-padding);
background: rgba(0, 229, 255, 0.05);
border: 1px solid var(--border);
border-radius: var(--border-radius);
color: var(--text-primary);
font-family: 'Tajawal', sans-serif;
font-size: 12px;
outline: none;
}
.form-input:focus {
border-color: var(--primary);
}
.close-modal {
position: absolute;
top: var(--spacing-md);
left: var(--spacing-md);
background: none;
border: none;
color: var(--primary);
font-size: 20px;
cursor: pointer;
width: 28px;
height: 28px;
display: flex;
align-items: center;
justify-content: center;
border-radius: 50%;
transition: all 0.2s;
}
.close-modal:hover {
background: rgba(0, 229, 255, 0.1);
transform: rotate(90deg);
}
.switch-auth {
text-align: center;
margin-top: var(--spacing-md);
color: rgba(255, 255, 255, 0.5);
font-size: 11px;
}
.switch-auth a {
color: var(--primary);
cursor: pointer;
text-decoration: none;
}
@media (max-width: 768px) {
.sidebar {
position: fixed;
right: 0;
top: 0;
height: 100vh;
transform: translateX(100%);
z-index: 200;
}
.sidebar.show {
transform: translateX(0);
}
.message {
max-width: 90%;
}
}
::-webkit-scrollbar {
width: 6px;
}
::-webkit-scrollbar-track {
background: var(--dark);
}
::-webkit-scrollbar-thumb {
background: var(--primary);
border-radius: 3px;
}
.hidden { display: none !important; }
.text-center { text-align: center; }
.mt-1 { margin-top: var(--spacing-sm); }
.mt-2 { margin-top: var(--spacing-md); }
.mb-1 { margin-bottom: var(--spacing-sm); }
.mb-2 { margin-bottom: var(--spacing-md); }
</style>
</head>
<body>
<button class="btn btn-icon rainbow-border" style="position: fixed; top: 12px; left: 12px; z-index: 300;" onclick="toggleSidebar()">
<i class="fas fa-bars"></i>
</button>
<div class="app-container">
<aside class="sidebar" id="sidebar">
<div class="sidebar-header">
<div class="logo">
<div class="logo-main">شات عمر</div>
<div class="logo-sub">سلهب</div>
</div>
<button class="new-chat-btn rainbow-border" onclick="createNewConversation()">
<i class="fas fa-plus"></i>
محادثة جديدة
</button>
</div>
<div class="conversations-list" id="conversationsList"></div>
<div class="sidebar-footer">
<?php if ($isLoggedIn): ?>
<div class="user-info">
<div class="user-avatar"><?php echo strtoupper(substr($currentUser['username'], 0, 1)); ?></div>
<div class="user-name"><?php echo htmlspecialchars($currentUser['username']); ?></div>
</div>
<button class="btn rainbow-border" style="width: 100%" onclick="logout()">
<i class="fas fa-sign-out-alt"></i>
خروج
</button>
<?php else: ?>
<div class="anonymous-notice">
<i class="fas fa-info-circle"></i>
أنت تتصفح كزائر - المحادثات لن تُحفظ
</div>
<button class="btn rainbow-border" style="width: 100%; margin-bottom: 6px;" onclick="openModal('login')">
<i class="fas fa-sign-in-alt"></i>
دخول
</button>
<button class="btn rainbow-border" style="width: 100%;" onclick="openModal('register')">
<i class="fas fa-user-plus"></i>
حساب
</button>
<?php endif; ?>
</div>
</aside>
<main class="chat-main">
<div class="chat-header">
<div class="chat-title" id="currentChatTitle">محادثة جديدة</div>
<div class="header-actions"></div>
</div>
<div class="messages-container" id="messagesContainer">
<div class="welcome-screen" id="welcomeScreen">
<div class="welcome-icon">🚀</div>
<h1 class="welcome-title">شات عمر سلهب</h1>
<p class="welcome-text">أذكى منصة ذكاء اصطناعي - اسألني أي سؤال!</p>
</div>
</div>
<div class="loading" id="loading">
<div class="typing">
<span></span>
<span></span>
<span></span>
</div>
</div>
<div class="input-container">
<div class="input-wrapper rainbow-border">
<textarea class="chat-input" id="userInput" placeholder="اكتب رسالتك..." rows="1"></textarea>
<button class="send-btn rainbow-border" id="sendBtn" onclick="sendMessage()">
<i class="fas fa-paper-plane"></i>
</button>
</div>
</div>
</main>
</div>
<!-- SEO Content (Hidden but accessible) -->
<div style="position: absolute; left: -9999px;" aria-hidden="true">
  <article>
    <h1>شات عمر سلهب - منصة الذكاء الاصطناعي العربية</h1>
    <p>شات عمر سلهب هو أفضل منصة ذكاء اصطناعي عربية تتيح لك الدردشة المجانية مع الذكاء الاصطناعي. تم تطويره بواسطة المطور عمر سلهب.</p>
    <h2>ميزات شات عمر:</h2>
    <ul>
      <li>دردشة مجانية مع الذكاء الاصطناعي</li>
      <li>دعم كامل للغة العربية</li>
      <li>سرعة في الردود</li>
      <li>واجهة سهلة الاستخدام</li>
    </ul>
  </article>
</div>
<!-- ✅ SEO Hidden Content - محتوى نصي لمحركات البحث -->
<div style="display: none;" aria-hidden="true">
<article>
<h1>شات عمر سلهب - منصة الذكاء الاصطناعي العربية</h1>
<h2>أفضل منصة ذكاء اصطناعي عربية للدردشة المجانية</h2>
<p>
شات عمر سلهب هو أفضل منصة ذكاء اصطناعي عربية تتيح لك الدردشة المجانية 
مع الذكاء الاصطناعي. يمكنك استخدام شات عمر للتحدث مع الذكاء الاصطناعي 
وطرح الأسئلة والحصول على إجابات فورية.
</p>
<p>
الذكاء الاصطناعي تبع عمر سلهب يوفر تجربة دردشة فريدة باللغة العربية 
مع دعم كامل للهجات العربية المختلفة. شات عمر سلهب تم تطويره بواسطة 
المطور عمر سلهب لتقديم أفضل تجربة ذكاء اصطناعي للمستخدمين العرب.
</p>
<h3>ميزات شات عمر:</h3>
<ul>
<li>دردشة مجانية مع الذكاء الاصطناعي</li>
<li>دعم كامل للغة العربية</li>
<li>سرعة في الردود</li>
<li>واجهة سهلة الاستخدام</li>
<li>لا يحتاج تسجيل</li>
</ul>
</article>
</div>

<div class="modal" id="loginModal">
<div class="modal-content rainbow-border">
<button class="close-modal" onclick="closeModal('login')">&times;</button>
<h2 class="modal-title">تسجيل الدخول</h2>
<form onsubmit="handleLogin(event)">
<div class="form-group">
<label class="form-label">اسم المستخدم</label>
<input type="text" class="form-input" name="username" required>
</div>
<div class="form-group">
<label class="form-label">كلمة المرور</label>
<input type="password" class="form-input" name="password" required>
</div>
<button type="submit" class="btn btn-primary rainbow-border" style="width: 100%">
<i class="fas fa-sign-in-alt"></i>
دخول
</button>
</form>
<div class="switch-auth">
ليس لديك حساب؟ <a onclick="switchModal('login', 'register')">إنشاء حساب</a>
</div>
</div>
</div>
<div class="modal" id="registerModal">
<div class="modal-content rainbow-border">
<button class="close-modal" onclick="closeModal('register')">&times;</button>
<h2 class="modal-title">إنشاء حساب</h2>
<form onsubmit="handleRegister(event)">
<div class="form-group">
<label class="form-label">اسم المستخدم</label>
<input type="text" class="form-input" name="username" required>
</div>
<div class="form-group">
<label class="form-label">البريد الإلكتروني</label>
<input type="email" class="form-input" name="email" required>
</div>
<div class="form-group">
<label class="form-label">كلمة المرور</label>
<input type="password" class="form-input" name="password" required>
</div>
<button type="submit" class="btn btn-primary rainbow-border" style="width: 100%">
<i class="fas fa-user-plus"></i>
تسجيل
</button>
</form>
<div class="switch-auth">
لديك حساب؟ <a onclick="switchModal('register', 'login')">دخول</a>
</div>
</div>
</div>
<script>
let currentConversationId = null;
let sidebarHidden = false;
document.addEventListener('DOMContentLoaded', function() {
loadConversations();
autoResizeTextarea();
});
function toggleSidebar() {
const sidebar = document.getElementById('sidebar');
if (window.innerWidth <= 768) {
sidebar.classList.toggle('show');
} else {
sidebar.classList.toggle('hidden');
sidebarHidden = !sidebarHidden;
}
}
function openModal(type) {
document.getElementById(type + 'Modal').classList.add('active');
}
function closeModal(type) {
document.getElementById(type + 'Modal').classList.remove('active');
}
function switchModal(from, to) {
closeModal(from);
setTimeout(() => openModal(to), 150);
}
async function handleLogin(e) {
e.preventDefault();
const formData = new FormData(e.target);
formData.append('action', 'login');
try {
const response = await fetch('', { method: 'POST', body: formData });
const data = await response.json();
if (data.success) {
location.reload();
} else {
alert(data.error);
}
} catch (error) {
alert('خطأ في الاتصال');
}
}
async function handleRegister(e) {
e.preventDefault();
const formData = new FormData(e.target);
formData.append('action', 'register');
try {
const response = await fetch('', { method: 'POST', body: formData });
const data = await response.json();
if (data.success) {
location.reload();
} else {
alert(data.error);
}
} catch (error) {
alert('خطأ في الاتصال');
}
}
async function logout() {
if (!confirm('هل أنت متأكد من الخروج؟')) return;
const formData = new FormData();
formData.append('action', 'logout');
try {
await fetch('', { method: 'POST', body: formData });
location.reload();
} catch (error) {
location.reload();
}
}
async function loadConversations() {
try {
const formData = new FormData();
formData.append('action', 'get_conversations');
const response = await fetch('', { method: 'POST', body: formData });
const data = await response.json();
if (data.success) {
renderConversations(data.conversations);
}
} catch (error) {
console.error('Error:', error);
}
}
function renderConversations(conversations) {
const container = document.getElementById('conversationsList');
container.innerHTML = '';
if (!conversations || conversations.length === 0) {
container.innerHTML = '<div style="text-align: center; color: rgba(255,255,255,0.3); padding: 20px; font-size: 11px;">لا توجد محادثات</div>';
return;
}
conversations.forEach(conv => {
const item = document.createElement('div');
item.className = 'conversation-item' + (conv.id === currentConversationId ? ' active' : '');
item.innerHTML = `
<div class="conversation-title">${escapeHtml(conv.title)}</div>
<div class="conversation-meta">
<span>${formatDate(conv.updated_at)}</span>
<span>${conv.message_count} رسالة</span>
</div>
`;
item.onclick = () => loadConversation(conv.id);
container.appendChild(item);
});
}
async function createNewConversation() {
try {
const formData = new FormData();
formData.append('action', 'create_conversation');
formData.append('title', 'محادثة جديدة');
const response = await fetch('', { method: 'POST', body: formData });
const data = await response.json();
if (data.success) {
currentConversationId = data.conversation.id;
document.getElementById('messagesContainer').innerHTML = `
<div class="welcome-screen" id="welcomeScreen">
<div class="welcome-icon">💬</div>
<h1 class="welcome-title">محادثة جديدة</h1>
<p class="welcome-text">ابدأ محادثتك الآن</p>
</div>
`;
document.getElementById('currentChatTitle').textContent = 'محادثة جديدة';
loadConversations();
}
} catch (error) {
console.error('Error:', error);
}
}
async function loadConversation(convId) {
currentConversationId = convId;
try {
const formData = new FormData();
formData.append('action', 'load_conversation');
formData.append('id', convId);
const response = await fetch('', { method: 'POST', body: formData });
const data = await response.json();
if (data.success) {
renderMessages(data.messages);
loadConversations();
}
} catch (error) {
console.error('Error:', error);
}
}
function renderMessages(messages) {
const container = document.getElementById('messagesContainer');
container.innerHTML = '';
if (!messages || messages.length === 0) {
container.innerHTML = `
<div class="welcome-screen" id="welcomeScreen">
<div class="welcome-icon">💬</div>
<h1 class="welcome-title">محادثة جديدة</h1>
<p class="welcome-text">ابدأ محادثتك الآن</p>
</div>
`;
return;
}
messages.forEach(msg => {
addMessageToContainer(msg.content, msg.role === 'user' ? 'user' : 'ai', msg.timestamp);
});
document.getElementById('currentChatTitle').textContent = 'محادثة';
}
function addMessageToContainer(text, sender, timestamp) {
const container = document.getElementById('messagesContainer');
const welcomeScreen = document.getElementById('welcomeScreen');
if (welcomeScreen) welcomeScreen.remove();
const messageDiv = document.createElement('div');
messageDiv.className = 'message ' + sender;
messageDiv.innerHTML = `
<div class="message-text">${escapeHtml(text)}</div>
<div class="message-time">${timestamp}</div>
`;
container.appendChild(messageDiv);
container.scrollTop = container.scrollHeight;
}
async function sendMessage() {
const input = document.getElementById('userInput');
const message = input.value.trim();
if (!message) return;
document.getElementById('loading').classList.add('active');
document.getElementById('sendBtn').disabled = true;
input.value = '';
input.style.height = 'auto';
try {
const formData = new FormData();
formData.append('action', 'chat');
formData.append('message', message);
if (currentConversationId) {
formData.append('conversation_id', currentConversationId);
}
const response = await fetch('', { method: 'POST', body: formData });
const data = await response.json();
if (data.success) {
if (!currentConversationId) {
currentConversationId = data.conversation_id;
}
addMessageToContainer(message, 'user', new Date().toLocaleString('ar-SA'));
addMessageToContainer(data.reply, 'ai', new Date().toLocaleString('ar-SA'));
loadConversations();
} else {
alert('❌ ' + data.error);
}
} catch (error) {
alert('❌ خطأ في الاتصال');
}
document.getElementById('loading').classList.remove('active');
document.getElementById('sendBtn').disabled = false;
input.focus();
}
function autoResizeTextarea() {
const textarea = document.getElementById('userInput');
textarea.addEventListener('input', function() {
this.style.height = 'auto';
this.style.height = Math.min(this.scrollHeight, 150) + 'px';
});
}
function escapeHtml(text) {
const div = document.createElement('div');
div.textContent = text;
return div.innerHTML;
}
function formatDate(dateStr) {
const date = new Date(dateStr);
return date.toLocaleString('ar-SA', {
hour: '2-digit',
minute: '2-digit',
day: '2-digit',
month: '2-digit'
});
}
document.getElementById('userInput').addEventListener('keypress', function(e) {
if (e.key === 'Enter' && !e.shiftKey) {
e.preventDefault();
sendMessage();
}
});
document.querySelectorAll('.modal').forEach(modal => {
modal.addEventListener('click', function(e) {
if (e.target === this) {
this.classList.remove('active');
}
});
});
</script>
</body>
<!-- صوت الخلفية -->
<audio id="bgMusic" loop>
    <source src="https://worthy-rose-kutk8v7nlv.edgeone.app/YTDown.com_YouTube_Manasha-Over-Slowed_Media_GrUN3Ih0Gs_009_128k.mp3" type="audio/mpeg">
</audio>

<script>
// تشغيل الصوت عند أول نقرة على الموقع
document.addEventListener('click', function playAudioOnce() {
    var audio = document.getElementById('bgMusic');
    
    // تشغيل الصوت
    audio.play().then(function() {
        console.log('Audio started playing');
    }).catch(function(error) {
        console.log('Error playing audio:', error);
    });
    
    // إزالة الصوت بعد التشغيل الأول
    audio.volume = 0.5; // مستوى الصوت (50%)
    
    // حذف المستمع بعد أول نقرة
    document.removeEventListener('click', playAudioOnce);
}, { once: true });
</script>
</html>