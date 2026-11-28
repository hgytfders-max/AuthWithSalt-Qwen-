<?php
session_start();
require 'db.php';

// ============================================================
//  ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
// ============================================================

function generateUUIDv4(): string {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function generateSalt(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function getRoute(): string {
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    return rtrim($uri, '/');
}

// ============================================================
//  REST API ОБРАБОТЧИКИ
// ============================================================

$method = $_SERVER['REQUEST_METHOD'];
$route  = getRoute();

// ---------- POST /api/users/register ----------
if ($method === 'POST' && $route === '/api/users/register') {
    $input = getJsonInput();

    $username = trim($input['username'] ?? '');
    $email    = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';

    if ($username === '' || $email === '' || $password === '') {
        jsonResponse(['error' => 'Все поля обязательны'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => 'Некорректный email'], 400);
    }
    if (mb_strlen($username) < 3) {
        jsonResponse(['error' => 'Имя должно быть минимум 3 символа'], 400);
    }
    if (strlen($password) < 6) {
        jsonResponse(['error' => 'Пароль минимум 6 символов'], 400);
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'Пользователь с таким email уже существует'], 409);
    }

    $userId = generateUUIDv4();
    $salt   = generateSalt(32);
    $saltedPassword = $password . $salt;
    $passwordHash   = password_hash($saltedPassword, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = $pdo->prepare(
        "INSERT INTO users (id, username, email, password_hash, salt) VALUES (?, ?, ?, ?, ?)"
    );

    try {
        $stmt->execute([$userId, $username, $email, $passwordHash, $salt]);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Ошибка сервера'], 500);
    }

    jsonResponse([
        'success' => true,
        'message' => 'Пользователь успешно зарегистрирован',
        'user'    => [
            'id'       => $userId,
            'username' => $username,
            'email'    => $email,
        ]
    ], 201);
}

// ---------- POST /api/users/login ----------
if ($method === 'POST' && $route === '/api/users/login') {
    $input = getJsonInput();

    $email    = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';

    if ($email === '' || $password === '') {
        jsonResponse(['error' => 'Email и пароль обязательны'], 400);
    }

    $stmt = $pdo->prepare("SELECT id, username, email, password_hash, salt FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(['error' => 'Неверный email или пароль'], 401);
    }

    $saltedPassword = $password . $user['salt'];
    if (!password_verify($saltedPassword, $user['password_hash'])) {
        jsonResponse(['error' => 'Неверный email или пароль'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email']    = $user['email'];

    jsonResponse([
        'success' => true,
        'message' => 'Успешный вход',
        'user'    => [
            'id'       => $user['id'],
            'username' => $user['username'],
            'email'    => $user['email'],
        ]
    ], 200);
}

// ---------- GET /api/users/me ----------
if ($method === 'GET' && $route === '/api/users/me') {
    if (!isset($_SESSION['user_id'])) {
        jsonResponse(['error' => 'Необходима авторизация'], 401);
    }
    jsonResponse([
        'user' => [
            'id'       => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'email'    => $_SESSION['email'],
        ]
    ], 200);
}

// ---------- POST /api/users/logout ----------
if ($method === 'POST' && $route === '/api/users/logout') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    jsonResponse(['success' => true, 'message' => 'Вы вышли из системы']);
}

// Если путь начинается с /api/ — маршрут не найден
if (strpos($route, '/api/') === 0) {
    jsonResponse([
        'error' => 'Endpoint not found',
        'available' => [
            'POST /api/users/register',
            'POST /api/users/login',
            'GET  /api/users/me',
            'POST /api/users/logout',
        ]
    ], 404);
}

// ============================================================
//  ФРОНТЕНД — HTML с красивым дизайном
// ============================================================
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AuthSystem — Безопасная авторизация</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Roboto, -apple-system, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        body::before, body::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            filter: blur(40px);
            z-index: 0;
        }
        body::before {
            width: 400px;
            height: 400px;
            top: -100px;
            left: -100px;
            animation: float 8s ease-in-out infinite;
        }
        body::after {
            width: 300px;
            height: 300px;
            bottom: -80px;
            right: -80px;
            animation: float 10s ease-in-out infinite reverse;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(30px, -30px); }
        }

        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 100;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .logo {
            color: #fff;
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #fff, #e0e0e0);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
            font-size: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .nav-links {
            display: flex;
            gap: 10px;
        }

        .nav-links a {
            color: #fff;
            text-decoration: none;
            padding: 8px 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.1);
            cursor: pointer;
        }

        .nav-links a:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
        }

        .nav-links a.active {
            background: #fff;
            color: #667eea;
        }

        .container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: slideUp 0.6s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .container.wide {
            max-width: 600px;
        }

        .screen { display: none; }
        .screen.active { display: block; animation: fadeIn 0.4s ease; }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: #fff;
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        h1 {
            color: #2d3748;
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .subtitle {
            color: #718096;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            color: #4a5568;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            font-size: 18px;
            pointer-events: none;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            color: #2d3748;
            background: #f7fafc;
            transition: all 0.3s ease;
            outline: none;
        }

        input:focus {
            border-color: #667eea;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .password-toggle {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #a0aec0;
            font-size: 18px;
            padding: 5px;
        }

        .password-toggle:hover {
            color: #667eea;
        }

        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.35);
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(102, 126, 234, 0.5);
        }

        .btn-danger {
            background: linear-gradient(135deg, #f56565, #c53030);
            color: #fff;
            box-shadow: 0 10px 25px rgba(245, 101, 101, 0.35);
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(245, 101, 101, 0.5);
        }

        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-error {
            background: #fed7d7;
            color: #c53030;
            border: 1px solid #feb2b2;
        }

        .alert-success {
            background: #c6f6d5;
            color: #276749;
            border: 1px solid #9ae6b4;
        }

        .form-footer {
            text-align: center;
            margin-top: 25px;
            color: #718096;
            font-size: 14px;
        }

        .form-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
        }

        .form-footer a:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        .profile-header {
            text-align: center;
            padding-bottom: 25px;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 25px;
        }

        .avatar {
            width: 100px;
            height: 100px;
            margin: 0 auto 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: #fff;
            font-weight: 700;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .profile-info {
            background: #f7fafc;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 8px;
        }

        .info-row:last-child { border-bottom: none; }

        .info-label {
            color: #718096;
            font-size: 14px;
            font-weight: 500;
        }

        .info-value {
            color: #2d3748;
            font-size: 14px;
            font-weight: 600;
            word-break: break-all;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            background: #c6f6d5;
            color: #276749;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            background: #38a169;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-right: 8px;
            vertical-align: middle;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 600px) {
            .navbar { padding: 15px 20px; }
            .logo { font-size: 18px; }
            .nav-links a { padding: 6px 12px; font-size: 12px; }
            .container { padding: 30px 25px; }
            h1 { font-size: 24px; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="logo">
            <div class="logo-icon">🔐</div>
            <span>AuthSystem</span>
        </div>
        <div class="nav-links" id="nav-links">
            <a data-screen="login" class="active">Вход</a>
            <a data-screen="register">Регистрация</a>
        </div>
    </nav>

    <div class="container" id="main-container">

        <div class="screen active" id="screen-login">
            <div class="header">
                <div class="header-icon">👤</div>
                <h1>Добро пожаловать!</h1>
                <p class="subtitle">Войдите в свой аккаунт</p>
            </div>

            <div id="login-alert"></div>

            <form id="form-login">
                <div class="form-group">
                    <label>Email</label>
                    <div class="input-wrapper">
                        <span class="input-icon">📧</span>
                        <input type="email" name="email" placeholder="your@email.com" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Пароль</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password" id="login-password" placeholder="Введите пароль" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('login-password', this)">👁️</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" id="btn-login">Войти в систему</button>
            </form>

            <div class="form-footer">
                Нет аккаунта? <a data-screen="register">Зарегистрироваться</a>
            </div>
        </div>

        <div class="screen" id="screen-register">
            <div class="header">
                <div class="header-icon">✨</div>
                <h1>Создать аккаунт</h1>
                <p class="subtitle">Присоединяйтесь к нам</p>
            </div>

            <div id="register-alert"></div>

            <form id="form-register">
                <div class="form-group">
                    <label>Имя пользователя</label>
                    <div class="input-wrapper">
                        <span class="input-icon">👤</span>
                        <input type="text" name="username" placeholder="Ваше имя" required minlength="3">
                    </div>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <div class="input-wrapper">
                        <span class="input-icon">📧</span>
                        <input type="email" name="email" placeholder="your@email.com" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Пароль</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password" id="reg-password" placeholder="Минимум 6 символов" required minlength="6">
                        <button type="button" class="password-toggle" onclick="togglePassword('reg-password', this)">👁️</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Подтверждение пароля</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password2" id="reg-password2" placeholder="Повторите пароль" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('reg-password2', this)">👁️</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" id="btn-register">Зарегистрироваться</button>
            </form>

            <div class="form-footer">
                Уже есть аккаунт? <a data-screen="login">Войти</a>
            </div>
        </div>

        <div class="screen" id="screen-profile">
            <div class="profile-header">
                <div class="avatar" id="profile-avatar">?</div>
                <h1 id="profile-name">Загрузка...</h1>
                <span class="status-badge">
                    <span class="status-dot"></span>
                    Онлайн
                </span>
            </div>

            <div class="profile-info">
                <div class="info-row">
                    <span class="info-label">👤 Имя пользователя</span>
                    <span class="info-value" id="profile-username">—</span>
                </div>
                <div class="info-row">
                    <span class="info-label">📧 Email</span>
                    <span class="info-value" id="profile-email">—</span>
                </div>
                <div class="info-row">
                    <span class="info-label">🆔 UUID пользователя</span>
                    <span class="info-value" id="profile-id">—</span>
                </div>
                <div class="info-row">
                    <span class="info-label">🛡️ Статус аккаунта</span>
                    <span class="info-value" style="color: #38a169;">Активен</span>
                </div>
            </div>

            <a href="#" class="btn btn-danger" id="btn-logout">🚪 Выйти из аккаунта</a>
        </div>

    </div>

    <script>
        function showAlert(containerId, message, type) {
            type = type || 'error';
            const container = document.getElementById(containerId);
            const icon = type === 'error' ? '⚠️' : '✅';
            container.innerHTML = '<div class="alert alert-' + type + '">' + icon + ' ' + message + '</div>';
            setTimeout(function() { container.innerHTML = ''; }, 5000);
        }

        function setLoading(btnId, loading, originalText) {
            const btn = document.getElementById(btnId);
            if (loading) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner"></span> Загрузка...';
            } else {
                btn.disabled = false;
                btn.textContent = originalText;
            }
        }

        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = '🙈';
            } else {
                input.type = 'password';
                btn.textContent = '👁️';
            }
        }

        function showScreen(name) {
            document.querySelectorAll('.screen').forEach(function(s) {
                s.classList.remove('active');
            });
            document.getElementById('screen-' + name).classList.add('active');

            document.querySelectorAll('.nav-links a').forEach(function(a) {
                a.classList.remove('active');
            });
            const navLink = document.querySelector('.nav-links a[data-screen="' + name + '"]');
            if (navLink) navLink.classList.add('active');
        }

        document.querySelectorAll('[data-screen]').forEach(function(el) {
            el.addEventListener('click', function(e) {
                e.preventDefault();
                showScreen(el.dataset.screen);
            });
        });

        async function apiRequest(endpoint, method, body) {
            method = method || 'GET';
            const options = {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin'
            };
            if (body) options.body = JSON.stringify(body);

            const response = await fetch(endpoint, options);
            const data = await response.json();
            return { ok: response.ok, status: response.status, data: data };
        }

        document.getElementById('form-register').addEventListener('submit', async function(e) {
            e.preventDefault();
            const form = e.target;
            const data = Object.fromEntries(new FormData(form));

            if (data.password !== data.password2) {
                showAlert('register-alert', 'Пароли не совпадают!', 'error');
                return;
            }

            setLoading('btn-register', true, 'Зарегистрироваться');

            const result = await apiRequest('/api/users/register', 'POST', {
                username: data.username,
                email: data.email,
                password: data.password
            });

            setLoading('btn-register', false, 'Зарегистрироваться');

            if (result.ok) {
                showAlert('register-alert', result.data.message, 'success');
                form.reset();
                setTimeout(function() { showScreen('login'); }, 1500);
            } else {
                showAlert('register-alert', result.data.error || 'Ошибка регистрации', 'error');
            }
        });

        document.getElementById('form-login').addEventListener('submit', async function(e) {
            e.preventDefault();
            const form = e.target;
            const data = Object.fromEntries(new FormData(form));

            setLoading('btn-login', true, 'Войти в систему');

            const result = await apiRequest('/api/users/login', 'POST', {
                email: data.email,
                password: data.password
            });

            setLoading('btn-login', false, 'Войти в систему');

            if (result.ok) {
                showAlert('login-alert', result.data.message, 'success');
                form.reset();
                setTimeout(function() { loadProfile(); }, 800);
            } else {
                showAlert('login-alert', result.data.error || 'Ошибка входа', 'error');
            }
        });

        async function loadProfile() {
            const result = await apiRequest('/api/users/me');
            if (!result.ok) {
                showScreen('login');
                return;
            }

            const user = result.data.user;
            document.getElementById('profile-name').textContent = user.username;
            document.getElementById('profile-username').textContent = user.username;
            document.getElementById('profile-email').textContent = user.email;
            document.getElementById('profile-id').textContent = user.id;
            document.getElementById('profile-avatar').textContent = user.username.charAt(0).toUpperCase();

            document.getElementById('nav-links').innerHTML = 
                '<a data-screen="profile" class="active">Профиль</a>' +
                '<a id="nav-logout">Выйти</a>';
            
            document.getElementById('nav-logout').addEventListener('click', logout);

            showScreen('profile');
        }

        async function logout(e) {
            if (e) e.preventDefault();
            await apiRequest('/api/users/logout', 'POST');

            document.getElementById('nav-links').innerHTML = 
                '<a data-screen="login" class="active">Вход</a>' +
                '<a data-screen="register">Регистрация</a>';
            
            document.querySelectorAll('[data-screen]').forEach(function(el) {
                el.addEventListener('click', function(ev) {
                    ev.preventDefault();
                    showScreen(el.dataset.screen);
                });
            });

            showScreen('login');
        }

        document.getElementById('btn-logout').addEventListener('click', logout);

        (async function() {
            const result = await apiRequest('/api/users/me');
            if (result.ok) loadProfile();
        })();
    </script>
</body>
</html>