<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$dbHost = 'localhost';
$dbName = 'u204218_animal_volunteer_db';
$dbUser = 'u204218_root';
$dbPass = '1';
$pdo = null;
$dbError = '';
$flash = ['type' => '', 'text' => ''];
try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    $dbError = 'Не удалось подключиться к базе данных. Проверьте настройки подключения.';
}
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: news.php');
    exit;
}
$canManageNews = false;
if ($pdo) {
    $roleStmt = $pdo->prepare(
        'SELECT r.role_name
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         WHERE u.id = :id
         LIMIT 1'
    );
    $roleStmt->execute(['id' => (int) $_SESSION['user_id']]);
    $roleName = $roleStmt->fetchColumn();
    $canManageNews = in_array($roleName, ['admin', 'volunteer'], true);
}
if (!$canManageNews) {
    header('Location: news.php');
    exit;
}
$editId = (int) ($_GET['edit'] ?? 0);
$editNews = null;
if ($pdo && $editId > 0) {
    $editStmt = $pdo->prepare('SELECT * FROM news_articles WHERE id = :id LIMIT 1');
    $editStmt->execute(['id' => $editId]);
    $editNews = $editStmt->fetch();
}
if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';
    if ($formType === 'delete_news') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $delStmt = $pdo->prepare('DELETE FROM news_articles WHERE id = :id LIMIT 1');
            $delStmt->execute(['id' => $id]);
        }
        header('Location: news-manage.php');
        exit;
    }
    if ($formType === 'save_news') {
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim($_POST['title_text'] ?? '');
        $body = trim($_POST['body_text'] ?? '');
        $eventTimer = trim($_POST['event_timer'] ?? '');
        $eventDate = trim($_POST['event_date'] ?? '');
        if (mb_strlen($title) < 5 || mb_strlen($title) > 255) {
            $flash = ['type' => 'error', 'text' => 'Заголовок должен содержать от 5 до 255 символов.'];
        } elseif (mb_strlen($body) < 20 || mb_strlen($body) > 20000) {
            $flash = ['type' => 'error', 'text' => 'Основной текст должен содержать от 20 до 20000 символов.'];
        } else {
            $photoPath = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                    $flash = ['type' => 'error', 'text' => 'Ошибка при загрузке изображения.'];
                } elseif ($_FILES['photo']['size'] > 8 * 1024 * 1024) {
                    $flash = ['type' => 'error', 'text' => 'Размер изображения не должен превышать 8 МБ.'];
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($_FILES['photo']['tmp_name']);
                    $allowed = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp',
                    ];
                    if (!isset($allowed[$mime])) {
                        $flash = ['type' => 'error', 'text' => 'Допустимые форматы изображения: JPG, PNG, WEBP.'];
                    } else {
                        $uploadDir = __DIR__ . '/img/news';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0775, true);
                        }
                        $filename = 'news_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
                        $fullPath = $uploadDir . '/' . $filename;
                        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $fullPath)) {
                            $flash = ['type' => 'error', 'text' => 'Не удалось сохранить изображение.'];
                        } else {
                            $photoPath = 'img/news/' . $filename;
                        }
                    }
                }
            }
            if ($flash['text'] === '') {
                if ($id > 0) {
                    $sql = 'UPDATE news_articles
                            SET title_text  = :title_text,
                                body_text   = :body_text,
                                event_timer = :event_timer,
                                event_date  = :event_date';
                    if ($photoPath !== null) {
                        $sql .= ', photo_path = :photo_path';
                    }
                    $sql .= ' WHERE id = :id';
                    $stmt = $pdo->prepare($sql);
                    $params = [
                        'title_text'  => $title,
                        'body_text'   => $body,
                        'event_timer' => $eventTimer !== '' ? str_replace('T', ' ', $eventTimer) : null,
                        'event_date'  => $eventDate !== '' ? $eventDate : null,
                        'id'          => $id,
                    ];
                    if ($photoPath !== null) {
                        $params['photo_path'] = $photoPath;
                    }
                    $stmt->execute($params);
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO news_articles (photo_path, user_id, title_text, body_text, event_timer, event_date)
                         VALUES (:photo_path, :user_id, :title_text, :body_text, :event_timer, :event_date)'
                    );
                    $stmt->execute([
                        'photo_path'  => $photoPath ?: 'img/news/default.jpg',
                        'user_id'     => (int) $_SESSION['user_id'],
                        'title_text'  => $title,
                        'body_text'   => $body,
                        'event_timer' => $eventTimer !== '' ? str_replace('T', ' ', $eventTimer) : null,
                        'event_date'  => $eventDate !== '' ? $eventDate : null,
                    ]);
                }
                header('Location: news-manage.php');
                exit;
            }
        }
    }
}
$news = [];
if ($pdo) {
    /* ← добавлено поле photo_path в SELECT */
    $newsStmt = $pdo->query('SELECT id, title_text, photo_path, created_at FROM news_articles ORDER BY created_at DESC');
    $news = $newsStmt->fetchAll();
}
function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Управление Новостями | Лапа Надежды</title>
    <link rel="icon" type="image/png" href="img/favicon.png" />
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-amber-50 text-stone-800">
<main class="mx-auto max-w-5xl px-4 sm:px-6 pb-16 pt-8">

    <!-- Breadcrumb -->
    <a href="news.php" class="inline-flex items-center gap-1 text-sm font-semibold text-orange-800 hover:text-orange-900 transition-colors">
        ← К новостям
    </a>

    <h1 class="mt-3 text-2xl sm:text-3xl font-bold text-orange-900 leading-tight">
        Управление новостями
    </h1>

    <!-- DB error -->
    <?php if ($dbError !== ''): ?>
        <p class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <?php echo h($dbError); ?>
        </p>
    <?php endif; ?>

    <!-- Flash message -->
    <?php if ($flash['text'] !== ''): ?>
        <p class="mt-4 rounded-xl border px-4 py-3 text-sm <?php echo $flash['type'] === 'error'
            ? 'border-red-200 bg-red-50 text-red-700'
            : 'border-emerald-200 bg-emerald-50 text-emerald-700'; ?>">
            <?php echo h($flash['text']); ?>
        </p>
    <?php endif; ?>

    <!-- ====== FORM ====== -->
    <section class="mt-6 rounded-2xl border border-amber-200 bg-white p-4 sm:p-6 shadow-sm">
        <h2 class="text-xl sm:text-2xl font-bold text-orange-900">
            <?php echo $editNews ? 'Редактирование новости' : 'Новая публикация'; ?>
        </h2>

        <!-- Info block -->
        <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-stone-700">
            <p class="font-semibold text-orange-900">Как работает блок событий</p>
            <p class="mt-2">
                Если заполнить поле «Таймер события», в карточке новости появится обратный отсчёт до начала.
                Если указать только дату события, будет показана фиксированная дата без секундного таймера.
            </p>
        </div>

        <form method="POST" enctype="multipart/form-data" class="mt-4 grid gap-4">
            <input type="hidden" name="form_type" value="save_news" />
            <input type="hidden" name="id" value="<?php echo (int) ($editNews['id'] ?? 0); ?>" />

            <!-- Title -->
            <label class="grid gap-1.5">
                <span class="font-semibold text-stone-900">Заголовок новости</span>
                <span class="text-sm text-stone-500">Краткий и понятный заголовок, который отразит суть публикации.</span>
                <input
                    name="title_text"
                    type="text"
                    required
                    value="<?php echo h((string) ($editNews['title_text'] ?? '')); ?>"
                    placeholder="Например: Благотворительный фестиваль в это воскресенье"
                    class="rounded-lg border border-amber-300 px-4 py-3 text-sm sm:text-base outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition"
                />
            </label>

            <!-- Body -->
            <label class="grid gap-1.5">
                <span class="font-semibold text-stone-900">Основной текст</span>
                <span class="text-sm text-stone-500">Подробное описание новости, статьи или события: что, где, когда и для кого.</span>
                <textarea
                    name="body_text"
                    rows="6"
                    required
                    placeholder="Опишите новость подробнее"
                    class="rounded-lg border border-amber-300 px-4 py-3 text-sm sm:text-base outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition resize-y"
                ><?php echo h((string) ($editNews['body_text'] ?? '')); ?></textarea>
            </label>

            <!-- Timer + Date — stack on mobile, two columns on sm+ -->
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1.5">
                    <span class="font-semibold text-stone-900">Таймер события</span>
                    <span class="text-sm text-stone-500">Укажите точную дату и время начала, чтобы запустился обратный отсчёт.</span>
                    <input
                        name="event_timer"
                        type="datetime-local"
                        value="<?php echo isset($editNews['event_timer']) && $editNews['event_timer']
                            ? h(str_replace(' ', 'T', substr($editNews['event_timer'], 0, 16)))
                            : ''; ?>"
                        class="rounded-lg border border-amber-300 px-4 py-3 text-sm sm:text-base outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition"
                    />
                </label>

                <label class="grid gap-1.5">
                    <span class="font-semibold text-stone-900">Дата события</span>
                    <span class="text-sm text-stone-500">Если точное время неизвестно, оставьте только дату проведения события.</span>
                    <input
                        name="event_date"
                        type="date"
                        value="<?php echo h((string) ($editNews['event_date'] ?? '')); ?>"
                        class="rounded-lg border border-amber-300 px-4 py-3 text-sm sm:text-base outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition"
                    />
                </label>
            </div>

            <!-- Current photo preview (edit mode) -->
            <?php if ($editNews && !empty($editNews['photo_path'])): ?>
                <div>
                    <p class="mb-2 text-sm font-semibold text-stone-700">Текущее фото новости</p>
                    <img
                        src="<?php echo h($editNews['photo_path']); ?>"
                        alt="Текущее фото новости"
                        class="h-40 sm:h-48 w-full max-w-sm rounded-xl object-cover ring-1 ring-amber-200"
                        onerror="this.onerror=null;this.src='img/news/default.jpg';"
                    />
                </div>
            <?php endif; ?>

            <!-- Photo upload -->
            <label class="grid gap-1.5">
                <span class="font-semibold text-stone-900">Фото новости</span>
                <span class="text-sm text-stone-500">Изображение для карточки публикации (JPG, PNG, WEBP до 8 МБ).</span>
                <input
                    name="photo"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="rounded-lg border border-amber-300 bg-white px-4 py-3 text-sm
                           file:mr-3 file:rounded-md file:border-0 file:bg-amber-100
                           file:px-3 file:py-2 file:text-sm file:font-semibold file:text-orange-800
                           file:cursor-pointer cursor-pointer"
                />
            </label>

            <!-- Buttons -->
            <div class="flex flex-wrap gap-3">
                <button
                    type="submit"
                    class="rounded-lg bg-orange-700 px-6 py-3 text-sm sm:text-base font-semibold text-white transition hover:bg-orange-800 active:scale-95"
                >
                    <?php echo $editNews ? 'Сохранить' : 'Опубликовать'; ?>
                </button>
                <?php if ($editNews): ?>
                    <a
                        href="news-manage.php"
                        class="rounded-lg border border-amber-300 px-6 py-3 text-sm sm:text-base font-semibold text-orange-800 transition hover:bg-amber-100 active:scale-95"
                    >
                        Отмена
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- ====== NEWS LIST ====== -->
    <section class="mt-6 space-y-3">
        <?php if (empty($news)): ?>
            <p class="rounded-xl border border-amber-200 bg-white p-6 text-center text-stone-500">
                Публикаций пока нет.
            </p>
        <?php endif; ?>

        <?php foreach ($news as $item): ?>
            <article class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 rounded-xl border border-amber-200 bg-white p-3 sm:p-4 shadow-sm">

                <!-- Photo -->
                <div class="shrink-0 w-full sm:w-20 h-36 sm:h-16 rounded-lg overflow-hidden bg-amber-100">
                    <img
                        src="<?php echo h(!empty($item['photo_path']) ? $item['photo_path'] : 'img/news/default.jpg'); ?>"
                        alt="<?php echo h($item['title_text']); ?>"
                        class="w-full h-full object-cover"
                        onerror="this.onerror=null;this.src='img/news/default.jpg';"
                    />
                </div>

                <!-- Info -->
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-stone-900 leading-snug line-clamp-2">
                        <?php echo h($item['title_text']); ?>
                    </p>
                    <p class="mt-0.5 text-sm text-stone-500">
                        <?php echo h(date('d.m.Y H:i', strtotime($item['created_at']))); ?>
                    </p>
                </div>

                <!-- Actions -->
                <div class="flex gap-2 shrink-0 flex-wrap sm:flex-nowrap">
                    <a
                        href="news-manage.php?edit=<?php echo (int) $item['id']; ?>"
                        class="flex-1 sm:flex-none text-center rounded-lg border border-amber-300 px-3 sm:px-4 py-2 text-sm font-semibold text-orange-800 transition hover:bg-amber-100 active:scale-95 whitespace-nowrap"
                    >
                        Редактировать
                    </a>
                    <form method="POST" onsubmit="return confirm('Удалить публикацию?');" class="flex-1 sm:flex-none">
                        <input type="hidden" name="form_type" value="delete_news" />
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>" />
                        <button
                            type="submit"
                            class="w-full rounded-lg border border-red-200 px-3 sm:px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 active:scale-95"
                        >
                            Удалить
                        </button>
                    </form>
                </div>

            </article>
        <?php endforeach; ?>
    </section>

</main>
</body>
</html>