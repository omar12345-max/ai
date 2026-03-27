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
// 📤 GET USER DATA FOR FRONTEND
// ============================================================================
 $isLoggedIn = isset($_SESSION['user']);
 $currentUser = $isLoggedIn ? $_SESSION['user'] : null;
 $csrfToken = Security::generateCSRF();

// Return user data as JSON for the frontend
if (isset($_GET['get_user_data'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'isLoggedIn' => $isLoggedIn,
        'user' => $currentUser,
        'csrfToken' => $csrfToken,
        'appName' => APP_NAME,
        'appVersion' => APP_VERSION
    ]);
    exit;
}
?>