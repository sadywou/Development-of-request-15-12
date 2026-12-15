<?php
declare(strict_types=1);
$dbFile = __DIR__ . '/database.sqlite';
$pdo = new PDO('sqlite:' . $dbFile, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS offers (
    id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL,
    title TEXT NOT NULL, description TEXT NOT NULL,
    type TEXT NOT NULL CHECK(type IN ('help','skill','request')),
    category TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'active',
    created_at TEXT NOT NULL, FOREIGN KEY(user_id) REFERENCES users(id)
)");
$count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count === 0) {
    $pdo->exec("INSERT INTO users(name) VALUES
        ('Анна Петрова'),('Иван Смирнов'),('Мария Кузнецова'),('Дмитрий Иванов')");
}
$count = (int)$pdo->query('SELECT COUNT(*) FROM offers')->fetchColumn();
if ($count === 0) {
    $stmt = $pdo->prepare('INSERT INTO offers(user_id,title,description,type,category,status,created_at) VALUES(?,?,?,?,?,?,?)');
    $rows = [
        [1,'Помощь с математикой','Объясню производные и интегралы.','help','Математика','active','2026-03-10 12:00:00'],
        [2,'Основы Python','Вводное занятие по Python и разбор задач.','skill','Программирование','active','2026-03-12 09:30:00'],
        [3,'Практика английского','Ищу напарника для разговорной практики.','request','Иностранные языки','active','2026-03-15 15:20:00'],
        [4,'Создание сайтов','Поделюсь навыками HTML и CSS.','skill','Программирование','active','2026-03-18 10:00:00'],
        [1,'Подготовка к физике','Помогу повторить механику.','help','Физика','active','2026-03-20 14:45:00'],
    ];
    foreach ($rows as $row) $stmt->execute($row);
}
$pdo->exec("CREATE TABLE IF NOT EXISTS requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    offer_id INTEGER NOT NULL,
    sender_id INTEGER NOT NULL,
    receiver_id INTEGER NOT NULL,
    message TEXT,
    status TEXT NOT NULL DEFAULT 'pending'
      CHECK(status IN ('pending','accepted','rejected','cancelled')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT,
    FOREIGN KEY(offer_id) REFERENCES offers(id),
    FOREIGN KEY(sender_id) REFERENCES users(id),
    FOREIGN KEY(receiver_id) REFERENCES users(id),
    UNIQUE(offer_id, sender_id)
)");
