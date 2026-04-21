# IWNO10: Управление секретами в контейнерах

## Цель работы

Целью работы является знакомство с методами управления секретами в контейнерах.

## Задание

Создать многосервисное приложение с контейнерами, использующими секреты.

## Подготовка

Для выполнения работы на компьютере должен быть установлен Docker.  
Лабораторная работа выполняется на основе проекта `containers08`.

## Ход выполнения работы

### 1. Создание проекта

Был создан репозиторий `containers10`, в который было скопировано содержимое проекта `containers08`.

Структура проекта после подготовки

```text
containers10
├── docker-compose.yaml
├── Dockerfile
├── nginx.conf
├── site
│   ├── index.php
│   ├── config.php
│   ├── Database.php
│   └── ...
└── secrets
    ├── root_secret
    ├── user
    └── secret
````

---

### 2. Настройка многосервисного приложения

В проекте использовались три сервиса

 `frontend` - веб-сервер Nginx  
 `backend` - PHP-приложение  
 `database` - СУБД MariaDB  

В ходе выполнения лабораторной работы файл `docker-compose.yaml` был исправлен и дополнен.

Итоговый файл `docker-compose.yaml`

```yaml
services
  frontend
    image nginxlatest
    ports
      - 8080
    volumes
      - .sitevarwwwhtml
      - .nginx.confetcnginxconf.ddefault.conf
    depends_on
      - backend
    networks
      - frontend

  backend
    build
      context .
      dockerfile Dockerfile
    environment
      MYSQL_HOST database
      MYSQL_DATABASE my_database
    depends_on
      - database
    secrets
      - user
      - secret
    networks
      - backend
      - frontend

  database
    image mariadblatest
    environment
      MYSQL_ROOT_PASSWORD_FILE runsecretsroot_secret
      MYSQL_DATABASE my_database
      MYSQL_USER_FILE runsecretsuser
      MYSQL_PASSWORD_FILE runsecretssecret
    secrets
      - root_secret
      - user
      - secret
    networks
      - backend
      - frontend

networks
  frontend {}
  backend {}

secrets
  root_secret
    file .secretsroot_secret
  user
    file .secretsuser
  secret
    file .secretssecret
```

---

### 3. Изменение Dockerfile

Так как приложение было переведено с SQLite на MariaDB, в `Dockerfile` вместо расширения `pdo_sqlite` было установлено расширение `pdo_mysql`.

Файл `Dockerfile`

```dockerfile
FROM php7.4-fpm AS base

RUN apt-get update && 
    apt-get install -y libzip-dev && 
    docker-php-ext-install pdo_mysql

COPY site varwwwhtml
```

---

### 4. Настройка Nginx

Для фронтенд-сервиса был использован конфигурационный файл Nginx из предыдущей лабораторной работы.

Файл `nginx.conf`

```nginx
server {
    listen 80;
    server_name _;
    root /var/www/html;
    index index.php;
    location / {
        try_files $uri $uri/ /index.php?$args;
    }
    location ~ \.php$ {
        fastcgi_pass backend:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

### 5. Изменение класса Database

Класс-обёртка над базой данных был изменён таким образом, чтобы конструктор принимал DSN, имя пользователя и пароль.

Фрагмент файла `Database.php`

```php
php

class Database
{
    private PDO $pdo;

    public function __construct(string $dsn, string $username, string $password)
    {
        $this-pdo = new PDO($dsn, $username, $password);
        $this-pdo-setAttribute(PDOATTR_ERRMODE, PDOERRMODE_EXCEPTION);
        $this-pdo-setAttribute(PDOATTR_DEFAULT_FETCH_MODE, PDOFETCH_ASSOC);
    }

    public function query(string $sql, array $params = [])
    {
        $stmt = $this-pdo-prepare($sql);
        $stmt-execute($params);
        return $stmt;
    }
}
```

---

### 6. Изменение файла index.php

Файл `index.php` был обновлён для использования нового конструктора класса `Database`.

Фрагмент файла `index.php`

```php
php

require_once 'config.php';
require_once 'Database.php';

$dsn = mysqlhost={$config['db']['host']};dbname={$config['db']['database']};charset=utf8;

$db = new Database($dsn, $config['db']['username'], $config['db']['password']);
```

---

### 7. Изменение файла config.php

Для подключения к базе данных были использованы переменные окружения и секреты, смонтированные в контейнер.

В формулировке задания была указана функция `get_file_contents`, однако в PHP используется функция `file_get_contents`, поэтому в рабочем варианте была реализована вспомогательная функция чтения секретов из файлов.

Файл `config.php`

```php
php

function read_secret(string $path) string
{
    return trim(file_get_contents($path));
}

$config = [];

$config['db']['host'] = getenv('MYSQL_HOST');
$config['db']['database'] = getenv('MYSQL_DATABASE');
$config['db']['username'] = read_secret('runsecretsuser');
$config['db']['password'] = read_secret('runsecretssecret');
```

---

### 8. Создание секретов

В проекте была создана директория `secrets`, в которую помещены следующие файлы

 `root_secret` - пароль суперпользователя базы данных
 `user` - имя пользователя базы данных
 `secret` - пароль пользователя базы данных

Пример содержимого файлов

Файл `secretsroot_secret`

```
rootpassword
```

Файл `secretsuser`

```
user
```

Файл `secretssecret`

```
userpassword
```

---

### 9. Запуск приложения

Для запуска многосервисного приложения использовалась команда

```bash
docker compose up --build
```


В результате были собраны и запущены контейнеры

 `frontend`;
 `backend`;
 `database`.

 ![](images/тестирование.png)


Приложение успешно запустилось, а в логах было видно, что

 MariaDB инициализирована и готова принимать подключения
 PHP-FPM запущен и готов обрабатывать запросы
 Nginx успешно стартовал

Для проверки состояния контейнеров можно использовать команду

```bash
docker compose ps
```

---

### 10. Проверка безопасности образа

Для работы `docker scout` необходимо зайти в аккаунт docker с помощью команды:

![](images/docker%20login.png)

Для базовой проверки образа backend-сервиса использовалась команда

```bash
docker scout quickview containers10-backend
```
![](images/docker%20scout.png)
![](images/docker%20scout%20cves.png)

Команда позволяет получить краткую сводку по образу и проверить его на наличие известных уязвимостей.

---

## Ответы на контрольные вопросы

### 1. Почему плохо передавать секреты в образ при сборке

Передавать секреты в образ при сборке плохо, потому что такие данные могут сохраниться в слоях образа, истории сборки или метаданных. Если секреты задаются через `ARG` или `ENV` в Dockerfile, они могут попасть в итоговый образ и стать доступными третьим лицам. 

### 2. Как можно безопасно управлять секретами в контейнерах

Безопасно управлять секретами можно несколькими способами

 - использовать Docker Secrets
 - ограничивать доступ к секретам только тем сервисам, которым они действительно нужны
 - хранить секреты отдельно от исходного кода и Dockerfile
 использовать внешние системы управления секретами

### 3. Как использовать Docker Secrets для управления конфиденциальной информацией

Для использования Docker Secrets необходимо

1. создать файлы с секретными данными
2. описать их в секции `secrets` файла `docker-compose.yaml`
3. подключить секреты только к тем сервисам, которым они нужны
4. читать секреты внутри контейнера из каталога `runsecrets`

В данной лабораторной работе секреты были определены в секции `secrets` и подключены к сервисам `backend` и `database`.
Сервис `database` использовал переменные `MYSQL_ROOT_PASSWORD_FILE`, `MYSQL_USER_FILE` и `MYSQL_PASSWORD_FILE`, а сервис `backend` считывал секреты из файлов `runsecretsuser` и `runsecretssecret` в файле `config.php`.

---

## Вывод

В ходе выполнения лабораторной работы было создано многосервисное приложение на базе Docker Compose, включающее Nginx, PHP-FPM и MariaDB.
Приложение было переведено с SQLite на MariaDB, а конфиденциальные данные для подключения к базе данных были вынесены из конфигурации в Docker Secrets.

В результате выполнения работы были изучены основные подходы к безопасному хранению и использованию секретов в контейнерах. Использование Docker Secrets позволяет не хранить пароли в исходном коде, Dockerfile и переменных окружения в явном виде, а также выдавать доступ к секретам только тем сервисам, которым он необходим.

Таким образом, цель работы была достигнута были освоены методы управления секретами в контейнерах и получены практические навыки настройки многоконтейнерного приложения с безопасной передачей конфиденциальных данных.

---

## Библиография

1. [Курс на "Moodle": "Контейнеризация и Виртуализация"](https://elearning.usm.md/course/view.php?id=6806)
2. [Первый взгляд на Docker Scout](https://vitkhab.pro/blog/2025-03-03-docker-scout-first-view/)
3. [Как организовать безопасное хранение секретов в Docker: лучшие практики](https://habr.com/ru/articles/872128/)
4. [PDO_MYSQL: драйвер модуля PDO для СУБД MySQL"](https://www.php.net/manual/ru/ref.pdo-mysql.php#ref.pdo-mysql)
5. [file_get_contents](https://www.php.net/manual/ru/function.file-get-contents.php)
