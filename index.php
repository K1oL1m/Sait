<?php
session_start();

$dbHost = 'localhost';
$dbName = 'u204218_animal_volunteer_db';
$dbUser = 'u204218_root';
$dbPass = '1';

$pdo = null;
$dbError = null;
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
    $dbError = 'Не удалось подключиться к базе данных. Проверьте настройки в начале файла index.php.';
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'delete_comment') {
        if (empty($_SESSION['user_id'])) {
            $flash = ['type' => 'error', 'text' => 'Недостаточно прав для удаления комментария.'];
        } else {
            $adminCheckStmt = $pdo->prepare(
                'SELECT r.role_name
                 FROM users u
                 INNER JOIN roles r ON r.id = u.role_id
                 WHERE u.id = :user_id
                 LIMIT 1'
            );
            $adminCheckStmt->execute(['user_id' => (int) $_SESSION['user_id']]);
            $currentRole = $adminCheckStmt->fetchColumn();

            if ($currentRole !== 'admin') {
                $flash = ['type' => 'error', 'text' => 'Удаление комментариев доступно только администратору.'];
            } else {
                $commentId = (int) ($_POST['comment_id'] ?? 0);
                if ($commentId > 0) {
                    $deleteStmt = $pdo->prepare('DELETE FROM comments WHERE id = :id LIMIT 1');
                    $deleteStmt->execute(['id' => $commentId]);
                }
                header('Location: index.php#comments');
                exit;
            }
        }
    }

    if ($formType === 'comment') {
        if (empty($_SESSION['user_id'])) {
            $flash = ['type' => 'error', 'text' => 'Оставлять комментарии могут только авторизованные пользователи.'];
        } else {
            $commentText = trim($_POST['comment_text'] ?? '');
            $rating = (int) ($_POST['rating'] ?? 0);

            if ($commentText === '' || $rating < 1 || $rating > 5) {
                $flash = ['type' => 'error', 'text' => 'Заполните комментарий и выберите оценку от 1 до 5.'];
            } else {
                $insertCommentStmt = $pdo->prepare(
                    'INSERT INTO comments (user_id, comment_text, rating, commented_at) VALUES (:user_id, :comment_text, :rating, NOW())'
                );
                $insertCommentStmt->execute([
                    'user_id' => (int) $_SESSION['user_id'],
                    'comment_text' => $commentText,
                    'rating' => $rating,
                ]);

                header('Location: index.php#comments');
                exit;
            }
        }
    }
}

$latestNews = [];
$comments = [];
$isAdmin = false;

if ($pdo) {
    $newsStmt = $pdo->query(
        'SELECT n.id, n.photo_path, n.title_text, n.body_text, n.event_date, n.event_timer, n.created_at,
                CONCAT(u.first_name, " ", u.last_name) AS author_name
         FROM news_articles n
         INNER JOIN users u ON u.id = n.user_id
         ORDER BY n.created_at DESC
         LIMIT 3'
    );
    $latestNews = $newsStmt->fetchAll();

    $commentsStmt = $pdo->query(
        'SELECT c.id, c.comment_text, c.rating, c.commented_at, u.first_name, u.last_name, u.photo_path
         FROM comments c
         INNER JOIN users u ON u.id = c.user_id
         ORDER BY c.commented_at DESC'
    );
    $comments = $commentsStmt->fetchAll();

    if (!empty($_SESSION['user_id'])) {
        $roleStmt = $pdo->prepare(
            'SELECT r.role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = :user_id
             LIMIT 1'
        );
        $roleStmt->execute(['user_id' => (int) $_SESSION['user_id']]);
        $isAdmin = $roleStmt->fetchColumn() === 'admin';
    }
}

$isAuthorized = !empty($_SESSION['user_id']);

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function short_text(string $value, int $limit = 190): string {
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($value, 0, $limit, '...');
    }
    return strlen($value) > $limit ? substr($value, 0, $limit) . '...' : $value;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Лапа Надежды | Волонтерское движение по защите животных</title>
  <link rel="icon" type="image/png" href="img/favicon.png" />
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-amber-50 text-stone-800">
  <header class="fixed inset-x-0 top-0 z-30 border-b border-amber-200 bg-amber-50/95 backdrop-blur-sm">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-6 py-4">
      <a href="index.php" class="text-2xl font-bold tracking-tight text-orange-800">Лапа Надежды</a>
      <nav aria-label="Главное меню" class="hidden lg:block">
        <ul class="flex items-center gap-6 text-sm font-medium text-stone-700">
          <li><a class="transition hover:text-orange-700" href="animals.php">Животные</a></li>
          <li><a class="transition hover:text-orange-700" href="help.php">Как помочь</a></li>
          <li><a class="transition hover:text-orange-700" href="volunteer.php">Волонтерство</a></li>
          <li><a class="transition hover:text-orange-700" href="news.php">Новости и статьи</a></li>
          <li><a class="transition hover:text-orange-700" href="about.php">О нас</a></li>
          <li><a class="transition hover:text-orange-700" href="contacts.php">Контакты</a></li>
          <li><a class="transition hover:text-orange-700" href="faq.php">FAQ</a></li>
        </ul>
      </nav>
      <div class="hidden items-center gap-3 lg:flex">
        <?php if ($isAuthorized): ?>
          <a href="profile.php" class="text-sm font-medium text-stone-700 transition hover:text-orange-700">Профиль</a>
          <a href="index.php?action=logout" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100">Выход</a>
        <?php else: ?>
          <a href="login.php" class="text-sm font-medium text-stone-700 transition hover:text-orange-700">Вход</a>
          <a href="register.php" class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-orange-800">Регистрация</a>
        <?php endif; ?>
      </div>
      <button id="mobile-menu-button" class="rounded-md border border-amber-300 px-3 py-2 text-sm font-medium text-orange-800 lg:hidden">Меню</button>
    </div>
    <nav id="mobile-menu" class="hidden border-t border-amber-200 bg-amber-50 lg:hidden" aria-label="Мобильное меню">
      <ul class="mx-auto grid max-w-6xl grid-cols-2 gap-2 px-6 py-3 text-sm font-medium text-stone-700">
        <li><a class="block py-2 hover:text-orange-700" href="animals.php">Животные</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="help.php">Как помочь</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="volunteer.php">Волонтерство</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="news.php">Новости и статьи</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="about.php">О нас</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="contacts.php">Контакты</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="faq.php">FAQ</a></li>
        <?php if ($isAuthorized): ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="profile.php">Профиль</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="index.php?action=logout">Выход</a></li>
        <?php else: ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="login.php">Вход</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="register.php">Регистрация</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main>
    <section class="relative min-h-screen overflow-hidden pt-28">
      <img src="img/hero.jpg" alt="Собака и кошка" class="absolute inset-0 h-full w-full object-cover" onerror="this.onerror=null;this.src='https://images.pexels.com/photos/4587994/pexels-photo-4587994.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=1200&w=1800';" />
      <div class="absolute inset-0 bg-gradient-to-r from-amber-100/90 via-amber-50/80 to-amber-100/60"></div>
      <div class="relative mx-auto max-w-6xl px-6 py-20 md:py-28">
        <h1 class="max-w-3xl text-4xl font-bold leading-tight text-stone-900 md:text-6xl">Лапа Надежды</h1>
        <p class="mt-3 text-xl font-semibold tracking-wide text-orange-900">Волонтерское движение по защите животных</p>
        <p class="mt-6 max-w-2xl text-lg text-stone-800 md:text-xl">
          Мы спасаем бездомных животных, лечим, социализируем и помогаем им найти дом. Каждый день волонтеры,
          кураторы и неравнодушные люди объединяются, чтобы у хвостиков был шанс на счастливую жизнь.
        </p>
        <div class="mt-8 flex flex-wrap gap-4">
          <a href="animals.php" class="inline-flex items-center justify-center rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800">Взять питомца</a>
          <a href="volunteer.php" class="inline-flex items-center justify-center rounded-lg bg-amber-100 px-6 py-3 font-semibold text-orange-900 ring-1 ring-amber-300 transition hover:bg-amber-200">Стать волонтером</a>
          <a href="help.php" class="inline-flex items-center justify-center rounded-lg bg-stone-900 px-6 py-3 font-semibold text-amber-50 transition hover:bg-stone-800">Помочь</a>
        </div>
      </div>
    </section>

    <?php if ($dbError): ?>
      <section class="mx-auto max-w-6xl px-6 py-10">
        <p class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($dbError); ?></p>
      </section>
    <?php endif; ?>

    <?php if ($flash['text'] !== ''): ?>
      <section class="mx-auto max-w-6xl px-6 py-6">
        <p class="rounded-xl px-4 py-3 <?php echo $flash['type'] === 'error' ? 'border border-red-200 bg-red-50 text-red-700' : 'border border-emerald-200 bg-emerald-50 text-emerald-700'; ?>">
          <?php echo h($flash['text']); ?>
        </p>
      </section>
    <?php endif; ?>

    <section class="mx-auto max-w-6xl px-6 py-16 md:py-20" id="about-movement">
      <h2 class="text-3xl font-bold text-orange-900">Кто мы</h2>
      <p class="mt-4 max-w-3xl text-lg leading-relaxed text-stone-700">
        Лапа Надежды - это сообщество волонтеров, которое помогает животным, оказавшимся на улице или в тяжелых
        условиях. Мы сотрудничаем с ветклиниками, организуем временные передержки, проводим просветительские акции
        и сопровождаем животных до момента, когда они обретают новый дом.
      </p>
    </section>

    <section class="mx-auto max-w-6xl px-6 py-8 md:py-12" id="latest-news">
      <h2 class="text-3xl font-bold text-orange-900">Последние новости</h2>
      <p class="mt-3 text-stone-700">Свежие события команды и истории наших подопечных.</p>
      <div class="mt-8 grid gap-8 md:grid-cols-3">
        <?php if (count($latestNews) === 0): ?>
          <p class="text-stone-600">Новостей пока нет.</p>
        <?php else: ?>
          <?php foreach ($latestNews as $news): ?>
            <a href="news.php" class="block h-full">
            <article class="flex h-full flex-col overflow-hidden rounded-xl border border-amber-100 bg-white shadow-sm transition hover:shadow-md">
              <img src="<?php echo h($news['photo_path'] ?: 'img/news/default.jpg'); ?>" alt="Новость" class="h-48 w-full object-cover" onerror="this.onerror=null;this.src='img/news/default.jpg';" />
              <div class="flex flex-1 flex-col p-6">
                <p class="text-sm text-stone-500"><?php echo h(date('d.m.Y H:i', strtotime($news['created_at']))); ?></p>
                <h3 class="mt-2 text-xl font-semibold leading-snug text-stone-900"><?php echo h($news['title_text']); ?></h3>
                <p class="mt-3 flex-1 text-stone-700"><?php echo h(short_text($news['body_text'], 190)); ?></p>
                <p class="mt-3 text-sm text-stone-500">Автор: <?php echo h($news['author_name']); ?></p>
              </div>
            </article>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <section class="mx-auto max-w-6xl px-6 pb-20 pt-14" id="comments">
      <h2 class="text-3xl font-bold text-orange-900">Комментарии</h2>
      <p class="mt-3 text-stone-700">Отзывы наших гостей и волонтеров. Оставить комментарий могут только авторизованные пользователи.</p>

      <div id="comments-list" class="mt-8 space-y-4">
        <?php if (count($comments) === 0): ?>
          <p class="text-stone-600">Комментариев пока нет.</p>
        <?php else: ?>
          <?php foreach ($comments as $index => $comment): ?>
            <?php $stars = str_repeat('★', (int) $comment['rating']) . str_repeat('☆', 5 - (int) $comment['rating']); ?>
            <article class="comment-item rounded-xl border border-amber-100 bg-white p-5 shadow-sm <?php echo $index >= 5 ? 'hidden' : ''; ?>">
              <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                  <img src="<?php echo h($comment['photo_path'] ?: 'img/users/default.jpg'); ?>" alt="Фото пользователя" class="h-11 w-11 rounded-full object-cover ring-1 ring-amber-200" onerror="this.onerror=null;this.src='img/users/default.jpg';" />
                  <p class="font-semibold text-stone-900"><?php echo h(trim($comment['first_name'] . ' ' . $comment['last_name'])); ?></p>
                </div>
                <div class="text-sm tracking-widest text-orange-400" aria-label="Оценка: <?php echo (int) $comment['rating']; ?>"><?php echo h($stars); ?></div>
              </div>
              <p class="mt-1 text-xs text-stone-400"><?php echo h(date('d.m.Y H:i:s', strtotime($comment['commented_at']))); ?></p>
              <p class="mt-3 text-stone-700"><?php echo h($comment['comment_text']); ?></p>
              <?php if ($isAdmin): ?>
                <form method="POST" class="mt-3">
                  <input type="hidden" name="form_type" value="delete_comment" />
                  <input type="hidden" name="comment_id" value="<?php echo (int) $comment['id']; ?>" />
                  <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                    Удалить комментарий
                  </button>
                </form>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php if (count($comments) > 5): ?>
        <button id="load-more-comments" type="button" class="mt-6 rounded-lg border border-amber-300 bg-white px-5 py-3 font-semibold text-orange-800 transition hover:bg-amber-100">
          Показать еще комментарии
        </button>
      <?php endif; ?>

      <?php if ($isAuthorized): ?>
        <form method="POST" class="mx-auto mt-8 grid max-w-2xl gap-5 rounded-2xl border border-amber-200 bg-amber-100/30 p-6" autocomplete="off">
          <input type="hidden" name="form_type" value="comment" />
          <h3 class="text-xl font-bold text-orange-900">Оставить комментарий</h3>
          <label class="grid gap-2">
            <span class="font-medium text-stone-800">Оценка</span>
            <select name="rating" required class="rounded-lg border border-amber-300 bg-white px-4 py-3 outline-none focus:border-orange-500">
              <option value="5">5 - Отлично</option>
              <option value="4">4 - Хорошо</option>
              <option value="3">3 - Нормально</option>
              <option value="2">2 - Плохо</option>
              <option value="1">1 - Очень плохо</option>
            </select>
          </label>
          <label class="grid gap-2">
            <span class="font-medium text-stone-800">Комментарий</span>
            <textarea name="comment_text" required rows="4" class="rounded-lg border border-amber-300 bg-white px-4 py-3 outline-none focus:border-orange-500" placeholder="Напишите сообщение"></textarea>
          </label>
          <button type="submit" class="w-fit rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-orange-800">Отправить комментарий</button>
        </form>
      <?php else: ?>
        <p class="mt-8 rounded-xl border border-amber-200 bg-white px-4 py-3 text-stone-700">
          Чтобы оставить комментарий, войдите в аккаунт: <a href="login.php" class="font-semibold text-orange-800 hover:text-orange-900">Вход</a>
        </p>
      <?php endif; ?>
    </section>
  </main>

  <footer class="border-t border-amber-200 bg-amber-100/60">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-6 py-6 text-sm text-stone-700">
      <p>© <?php echo date('Y'); ?> Лапа Надежды</p>
      <a href="contacts.php" class="hover:text-orange-700">Связаться с нами</a>
    </div>
  </footer>

  <script>
    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    menuButton.addEventListener('click', () => {
      mobileMenu.classList.toggle('hidden');
    });

    const loadMoreButton = document.getElementById('load-more-comments');
    const hiddenComments = Array.from(document.querySelectorAll('.comment-item.hidden'));
    let revealIndex = 0;

    if (loadMoreButton) {
      loadMoreButton.addEventListener('click', () => {
        const nextPack = hiddenComments.slice(revealIndex, revealIndex + 5);
        nextPack.forEach((item) => item.classList.remove('hidden'));
        revealIndex += nextPack.length;

        if (revealIndex >= hiddenComments.length) {
          loadMoreButton.classList.add('hidden');
        }
      });
    }
  </script>
</body>
</html>