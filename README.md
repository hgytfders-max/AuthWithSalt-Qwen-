# 🔐 AuthSystem — Безопасная система авторизации

Современная система регистрации и авторизации пользователей с REST API, реализованная на PHP + MySQL. Проект упакован в Docker-контейнеры для быстрого развёртывания на любой машине.

![PHP](httpsimg.shields.iobadgePHP-8.2-777BB4style=flat-square&logo=php)
![MySQL](httpsimg.shields.iobadgeMySQL-8.0-4479A1style=flat-square&logo=mysql)
![Docker](httpsimg.shields.iobadgeDocker-Ready-2496EDstyle=flat-square&logo=docker)
![License](httpsimg.shields.iobadgeLicense-MIT-greenstyle=flat-square)

---

## 📋 Содержание

- [Возможности](#-возможности)
- [Технологии](#-технологии)
- [Структура проекта](#-структура-проекта)
- [Быстрый старт (Docker)](#-быстрый-старт-docker)
- [Локальный запуск (OSPanelXAMPP)](#-локальный-запуск-ospanelxampp)
- [REST API](#-rest-api)
- [Тестирование API](#-тестирование-api)
- [Решение проблем](#-решение-проблем)
- [Лицензия](#-лицензия)

---

## ✨ Возможности

- 🔑 Регистрация и авторизация пользователей
- 🛡️ Хэширование паролей алгоритмом Bcrypt (cost=12)
- 🧂 Уникальная криптографическая соль для каждого пользователя (`random_bytes()`)
- 🆔 UUID v4 в качестве идентификаторов пользователей
- 🌐 REST API с JSON-ответами и правильными HTTP-кодами
- 🎨 Современный UI с glassmorphism-дизайном и анимациями
- 🐳 Docker-контейнеризация — запуск одной командой
- 🔒 Защита от SQL-инъекций (PDO + подготовленные запросы)
- 🛡️ Защита от XSS (`htmlspecialchars`)
- 🔐 Защита от фиксации сессии (`session_regenerate_id`)

---

## 🛠 Технологии

 Компонент  Технология 
----------------------
 Backend  PHP 8.2 
 База данных  MySQL 8.0 
 Веб-сервер  Apache 2.4 
 Контейнеризация  Docker + Docker Compose 
 Алгоритм хэширования  Bcrypt (PASSWORD_BCRYPT) 
 Идентификаторы  UUID v4 (RFC 4122) 
 Фронтенд  HTML5 + CSS3 + Vanilla JS 

---

## 📁 Структура проекта

```
AuthWithSalt
├── docker-compose.yml   # Конфигурация Docker Compose
├── Dockerfile           # Рецепт сборки PHP-контейнера
├── init.sql             # SQL для создания таблицы users
├── .htaccess            # Настройки Apache (красивые URL)
├── db.php               # Подключение к базе данных
├── index.php            # Главный файл (API + фронтенд)
└── README.md            # Документация (этот файл)
```

---

## 🚀 Быстрый старт (Docker)

### Шаг 1. Установите Docker Desktop

Скачайте и установите Docker Desktop с официального сайта
👉 [httpswww.docker.comproductsdocker-desktop](httpswww.docker.comproductsdocker-desktop)

### Шаг 2. Клонируйте или скачайте проект

```bash
git clone httpsgithub.comyour-usernameAuthWithSalt.git
cd AuthWithSalt
```

### Шаг 3. Запустите проект одной командой

```bash
docker compose up --build -d
```

Флаги
- `up` — запустить контейнеры
- `--build` — пересобрать образ (при первом запуске)
- `-d` — в фоновом режиме (detached)

### Шаг 4. Откройте браузер

Перейдите по адресу httplocalhost8080

🎉 Готово! Система авторизации работает.

---

## 💻 Локальный запуск (OSPanelXAMPP)

Если вы не хотите использовать Docker, можно запустить проект на локальном веб-сервере.

### Требования

- PHP 8.0+ с расширениями `pdo_mysql`, `mbstring`
- MySQL 8.0+
- Apache или Nginx

### Шаг 1. Создайте базу данных

Выполните SQL-запрос из файла `init.sql` в phpMyAdmin или через консоль MySQL

```sql
CREATE DATABASE auth_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE auth_system;
SOURCE init.sql;
```

### Шаг 2. Настройте подключение к БД

Откройте файл `db.php` и измените параметры подключения

```php
$host = '127.0.0.1';
$db   = 'auth_system';
$user = 'root';
$pass = '';  ваш пароль от MySQL
```

### Шаг 3. Поместите проект в папку веб-сервера

- OSPanel `COSPaneldomainsAuthWithSalt`
- XAMPP `CxampphtdocsAuthWithSalt`

### Шаг 4. Откройте в браузере

httplocalhostAuthWithSalt (или ваш домен в OSPanel)

---

## 🌐 REST API

### Endpoints

 Метод  URL  Описание 
----------------------
 `POST`  `apiusersregister`  Регистрация нового пользователя 
 `POST`  `apiuserslogin`  Авторизация пользователя 
 `GET`  `apiusersme`  Получить данные текущего пользователя 
 `POST`  `apiuserslogout`  Выход из системы 

### Примеры запросов и ответов

#### 🔹 Регистрация

Запрос
```http
POST apiusersregister
Content-Type applicationjson

{
  username Farid,
  email farid@example.com,
  password secret123
}
```

Ответ (201 Created)
```json
{
  success true,
  message Пользователь успешно зарегистрирован,
  user {
    id a3f2e8b1-4c5d-4e6f-9a7b-1c2d3e4f5a6b,
    username Farid,
    email farid@example.com
  }
}
```

#### 🔹 Вход

Запрос
```http
POST apiuserslogin
Content-Type applicationjson

{
  email farid@example.com,
  password secret123
}
```

Ответ (200 OK)
```json
{
  success true,
  message Успешный вход,
  user {
    id a3f2e8b1-4c5d-4e6f-9a7b-1c2d3e4f5a6b,
    username Farid,
    email farid@example.com
  }
}
```

#### 🔹 Получить текущего пользователя

Запрос
```http
GET apiusersme
```

Ответ (200 OK)
```json
{
  user {
    id a3f2e8b1-4c5d-4e6f-9a7b-1c2d3e4f5a6b,
    username Farid,
    email farid@example.com
  }
}
```

---

## 🧪 Тестирование API

### Через cURL

```bash
# Регистрация
curl -X POST httplocalhost8080apiusersregister 
  -H Content-Type applicationjson 
  -d '{usernameFarid,emailfarid@test.com,password123456}'

# Вход
curl -X POST httplocalhost8080apiuserslogin 
  -H Content-Type applicationjson 
  -d '{emailfarid@test.com,password123456}'

# Получить текущего пользователя
curl -X GET httplocalhost8080apiusersme 
  -b PHPSESSID=ваш_session_id

# Выход
curl -X POST httplocalhost8080apiuserslogout
```

### Через Postman

Импортируйте коллекцию запросов или создайте их вручную по примерам выше.

---

## 🐳 Полезные команды Docker

 Команда  Описание 
-------------------
 `docker compose ps`  Показать статус контейнеров 
 `docker compose logs`  Посмотреть логи всех контейнеров 
 `docker compose logs -f app`  Логи приложения в реальном времени 
 `docker compose down`  Остановить и удалить контейнеры 
 `docker compose down -v`  То же + удалить данные БД ⚠️ 
 `docker compose restart`  Перезапустить все контейнеры 
 `docker compose up --build -d`  Пересобрать и запустить 

### Зайти в MySQL консоль

```bash
docker exec -it auth_db mysql -u auth_user -p auth_system
# Пароль secret123
```

---

## 🛠 Решение проблем

### ❌ Ошибка `no configuration file provided not found`

Причина Вы не в папке проекта или файл называется неправильно.

Решение
```bash
cd путькпроекту
ls  # убедитесь, что docker-compose.yml на месте
docker compose up --build -d
```

### ❌ Ошибка `invalid interpolation format ... ${}`

Причина Проблема с переменными окружения в `.env`.

Решение Используйте версию `docker-compose.yml` без переменных (все пароли прописаны напрямую).

### ❌ Ошибка `did not find expected key`

Причина В YAML-файле использованы Tab вместо пробелов.

Решение Замените все Tab на 2 пробела. Используйте VS Code или Notepad++.

### ❌ Ошибка `Call to undefined function str_starts_with()`

Причина Версия PHP ниже 8.0.

Решение Замените `str_starts_with($route, 'api')` на `strpos($route, 'api') === 0`.

### ❌ База данных не создаётся

Решение
```bash
docker compose down -v
docker compose up --build -d
```
Флаг `-v` удалит старые volume, и `init.sql` выполнится заново.

---

## 🔒 Безопасность

Проект реализует следующие меры безопасности

- ✅ Bcrypt с cost=12 для хэширования паролей
- ✅ Уникальная соль для каждого пользователя (64 символа)
- ✅ UUID v4 вместо предсказуемых ID
- ✅ PDO prepared statements — защита от SQL-инъекций
- ✅ htmlspecialchars() — защита от XSS
- ✅ session_regenerate_id() — защита от фиксации сессии
- ✅ Универсальные сообщения об ошибках — защита от enumeration-атак

---

## 📝 Лицензия

Этот проект распространяется под лицензией MIT. Используйте freely! 🎉

---

## 👤 Автор

Создано с ❤️ для изучения безопасной разработки на PHP.

Вопросы и предложения открывайте Issue в репозитории.

---

div align=center

⭐ Если проект был полезен — поставьте звёздочку на GitHub!

div