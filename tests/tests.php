<?php

require_once __DIR__ . '/testframework.php';

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../modules/database.php';
require_once __DIR__ . '/../modules/page.php';

$tests = new TestFramework();

/**
 * Создает временную SQLite БД для тестов.
 */
function createTestDatabase(): Database
{
    $dbPath = sys_get_temp_dir() . '/php_test_db_' . uniqid() . '.sqlite';

    $db = new Database($dbPath);

    $db->Execute("
        CREATE TABLE IF NOT EXISTS page (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            content TEXT NOT NULL
        )
    ");

    return $db;
}

/**
 * Проверяет подключение к БД.
 */
function testDbConnection() {
    try {
        $db = createTestDatabase();
        return $db instanceof Database;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Проверяет метод Execute().
 */
function testDbExecute() {
    try {
        $db = createTestDatabase();

        $result = $db->Execute("
            CREATE TABLE IF NOT EXISTS test_table (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL
            )
        ");

        return $result === true;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Проверяет метод Fetch().
 */
function testDbFetch() {
    try {
        $db = createTestDatabase();

        $db->Create('page', [
            'title' => 'Fetch title',
            'content' => 'Fetch content'
        ]);

        $result = $db->Fetch("SELECT * FROM page WHERE title = 'Fetch title'");

        return is_array($result)
            && isset($result['title'])
            && $result['title'] === 'Fetch title';
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Проверяет метод Count().
 */
function testDbCount() {
    try {
        $db = createTestDatabase();

        $before = $db->Count('page');

        $db->Create('page', [
            'title' => 'Count test',
            'content' => 'Count content'
        ]);

        $after = $db->Count('page');

        return $after === $before + 1;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Проверяет метод Create().
 */
function testDbCreate() {
    try {
        $db = createTestDatabase();

        $id = $db->Create('page', [
            'title' => 'New page',
            'content' => 'New content'
        ]);

        return is_int($id) && $id > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Проверяет метод Read().
 */
function testDbRead() {
    try {
        $db = createTestDatabase();

        $id = $db->Create('page', [
            'title' => 'Read title',
            'content' => 'Read content'
        ]);

        $row = $db->Read('page', $id);

        return is_array($row)
            && isset($row['id'])
            && (int)$row['id'] === $id
            && $row['title'] === 'Read title'
            && $row['content'] === 'Read content';
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Проверяет метод Update().
 */
function testDbUpdate() {
    try {
        $db = createTestDatabase();

        $id = $db->Create('page', [
            'title' => 'Old title',
            'content' => 'Old content'
        ]);

        $updated = $db->Update('page', $id, [
            'title' => 'Updated title',
            'content' => 'Updated content'
        ]);

        $row = $db->Read('page', $id);

        return $updated === true
            && $row['title'] === 'Updated title'
            && $row['content'] === 'Updated content';
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Проверяет метод Delete().
 */
function testDbDelete() {
    try {
        $db = createTestDatabase();

        $id = $db->Create('page', [
            'title' => 'Delete title',
            'content' => 'Delete content'
        ]);

        $deleted = $db->Delete('page', $id);
        $row = $db->Read('page', $id);

        return $deleted === true && empty($row);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Проверяет создание объекта Page.
 */
function testPageConstruct() {
    try {
        $templatePath = sys_get_temp_dir() . '/template_' . uniqid() . '.tpl';
        file_put_contents($templatePath, '<h1>{{title}}</h1><p>{{content}}</p>');

        $page = new Page($templatePath);

        return $page instanceof Page;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Проверяет метод Render().
 */
function testPageRender() {
    try {
        $templatePath = sys_get_temp_dir() . '/template_' . uniqid() . '.tpl';
        file_put_contents($templatePath, '<h1>{{title}}</h1><p>{{content}}</p>');

        $page = new Page($templatePath);

        $html = $page->Render([
            'title' => 'Test title',
            'content' => 'Test content'
        ]);

        return is_string($html)
            && strpos($html, 'Test title') !== false
            && strpos($html, 'Test content') !== false;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Проверяет Render() с HTML-экранированием.
 */
function testPageRenderEscape() {
    try {
        $templatePath = sys_get_temp_dir() . '/template_' . uniqid() . '.tpl';
        file_put_contents($templatePath, '<div>{{content}}</div>');

        $page = new Page($templatePath);

        $html = $page->Render([
            'content' => '<script>alert("x")</script>'
        ]);

        return strpos($html, '<script>alert("x")</script>') === false
            && strpos($html, '&lt;script&gt;alert') !== false;
    } catch (Throwable $e) {
        return false;
    }
}

// add tests
$tests->add('Database connection', 'testDbConnection');
$tests->add('Database execute', 'testDbExecute');
$tests->add('Database fetch', 'testDbFetch');
$tests->add('Database count', 'testDbCount');
$tests->add('Database create', 'testDbCreate');
$tests->add('Database read', 'testDbRead');
$tests->add('Database update', 'testDbUpdate');
$tests->add('Database delete', 'testDbDelete');
$tests->add('Page construct', 'testPageConstruct');
$tests->add('Page render', 'testPageRender');
$tests->add('Page render escape', 'testPageRenderEscape');

// run tests
$tests->run();

echo $tests->getResult();