<?php
session_start();

$dbHost = 'localhost';
$dbName = 'u204218_animal_volunteer_db';
$dbUser = 'u204218_root';
$dbPass = '1';

$pdo = null;
$dbError = '';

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

$isAuthorized = !empty($_SESSION['user_id']);
$canManageNews = false;

if ($pdo && $isAuthorized) {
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

$news = [];
if ($pdo) {
    $newsStmt = $pdo->query(
        'SELECT n.id, n.photo_path, n.title_text, n.body_text, n.event_timer, n.event_date, n.created_at,
                CONCAT(u.first_name, " ", u.last_name) AS author_name
         FROM news_articles n
         INNER JOIN users u ON u.id = n.user_id
         ORDER BY n.created_at DESC'
    );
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
  <title>Новости И Статьи | Лапа Надежды</title>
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
          <li><a class="text-orange-800" href="news.php">Новости и статьи</a></li>
          <li><a class="transition hover:text-orange-700" href="about.php">О нас</a></li>
          <li><a class="transition hover:text-orange-700" href="contacts.php">Контакты</a></li>
          <li><a class="transition hover:text-orange-700" href="faq.php">FAQ</a></li>
        </ul>
      </nav>
      <div class="hidden items-center gap-3 lg:flex">
        <?php if ($isAuthorized): ?>
          <a href="profile.php" class="text-sm font-medium text-stone-700 transition hover:text-orange-700">Профиль</a>
          <a href="news.php?action=logout" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100">Выход</a>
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
        <li><a class="block py-2 text-orange-800" href="news.php">Новости и статьи</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="about.php">О нас</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="contacts.php">Контакты</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="faq.php">FAQ</a></li>
        <?php if ($isAuthorized): ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="profile.php">Профиль</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="news.php?action=logout">Выход</a></li>
        <?php else: ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="login.php">Вход</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="register.php">Регистрация</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main class="mx-auto max-w-6xl px-6 pb-16 pt-28">
    <section class="relative overflow-hidden rounded-3xl border border-amber-200 bg-white shadow-sm">
      <img src="img/news-hero.jpg" alt="Новости движения" class="h-80 w-full object-cover" onerror="this.onerror=null;this.src='https://images.pexels.com/photos/7210269/pexels-photo-7210269.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=900&w=1600';" />
      <div class="absolute inset-0 bg-gradient-to-r from-amber-50/92 via-amber-50/70 to-transparent"></div>
      <div class="absolute inset-0 flex items-end p-8 md:p-10">
        <div class="max-w-3xl">
          <h1 class="text-4xl font-bold text-orange-900 md:text-5xl">Новости и статьи</h1>
          <p class="mt-3 text-stone-700">События движения, истории подопечных и анонсы мероприятий с таймерами.</p>
        </div>
      </div>
    </section>

    <?php if ($dbError !== ''): ?>
      <p class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($dbError); ?></p>
    <?php endif; ?>

    <?php if ($canManageNews): ?>
      <div class="mt-6">
        <a href="news-manage.php" class="inline-flex rounded-lg border border-amber-300 bg-white px-5 py-2.5 text-sm font-semibold text-orange-800 transition hover:bg-amber-100">
          Управление новостями
        </a>
      </div>
    <?php endif; ?>

    <section class="mt-8 grid gap-8 md:grid-cols-2">
      <?php if (count($news) === 0): ?>
        <p class="text-stone-600">Пока нет публикаций.</p>
      <?php else: ?>
        <?php foreach ($news as $item): ?>
          <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
            <button type="button" class="js-open-photo block w-full cursor-zoom-in" data-full="<?php echo h($item['photo_path'] ?: 'img/news/default.jpg'); ?>" data-alt="<?php echo h($item['title_text']); ?>">
              <img src="<?php echo h($item['photo_path'] ?: 'img/news/default.jpg'); ?>" alt="Новость" class="h-56 w-full object-cover" onerror="this.onerror=null;this.src='img/news/default.jpg';" />
            </button>
            <div class="p-6">
              <p class="text-sm text-stone-500"><?php echo h(date('d.m.Y H:i', strtotime($item['created_at']))); ?> · <?php echo h($item['author_name']); ?></p>
              <h3 class="mt-2 text-2xl font-bold text-orange-900"><?php echo h($item['title_text']); ?></h3>
              <p class="mt-3 whitespace-pre-line text-stone-700"><?php echo h($item['body_text']); ?></p>

              <?php if (!empty($item['event_timer'])): ?>
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                  <p class="text-sm font-semibold text-orange-900">До начала события:</p>
                  <p class="news-countdown mt-1 text-lg font-bold text-stone-900" data-target="<?php echo h(date('c', strtotime($item['event_timer']))); ?>">Загрузка таймера...</p>
                </div>
              <?php elseif (!empty($item['event_date'])): ?>
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                  <p class="text-sm font-semibold text-orange-900">Дата события</p>
                  <p class="mt-1 text-lg font-bold text-stone-900"><?php echo h(date('d.m.Y', strtotime($item['event_date']))); ?></p>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </main>

  <div id="photo-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 p-4">
    <button id="photo-modal-close" type="button" class="absolute right-4 top-4 rounded-lg bg-white/90 px-3 py-1.5 text-sm font-semibold text-stone-800">Закрыть</button>
    <img id="photo-modal-image" src="" alt="Полное фото" class="max-h-[90vh] max-w-[95vw] object-contain" />
  </div>

  <script>
    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    menuButton.addEventListener('click', () => {
      mobileMenu.classList.toggle('hidden');
    });

    function updateCountdowns() {
      const timers = document.querySelectorAll('.news-countdown');
      const now = new Date();

      timers.forEach((timer) => {
        const target = new Date(timer.dataset.target);
        const diff = target - now;

        if (Number.isNaN(target.getTime())) {
          timer.textContent = 'Некорректная дата';
          return;
        }

        if (diff <= 0) {
          timer.textContent = 'Событие уже началось';
          return;
        }

        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
        const minutes = Math.floor((diff / (1000 * 60)) % 60);
        const seconds = Math.floor((diff / 1000) % 60);

        timer.textContent = `${days} дн. ${hours} ч. ${minutes} мин. ${seconds} сек.`;
      });
    }

    updateCountdowns();
    setInterval(updateCountdowns, 1000);

    const photoModal = document.getElementById('photo-modal');
    const photoModalImage = document.getElementById('photo-modal-image');
    const photoModalClose = document.getElementById('photo-modal-close');
    const photoButtons = document.querySelectorAll('.js-open-photo');

    photoButtons.forEach((button) => {
      button.addEventListener('click', () => {
        photoModalImage.src = button.dataset.full;
        photoModalImage.alt = button.dataset.alt || 'Фото новости';
        photoModal.classList.remove('hidden');
        photoModal.classList.add('flex');
      });
    });

    function closePhotoModal() {
      photoModal.classList.add('hidden');
      photoModal.classList.remove('flex');
      photoModalImage.src = '';
    }

    photoModalClose.addEventListener('click', closePhotoModal);
    photoModal.addEventListener('click', (event) => {
      if (event.target === photoModal) {
        closePhotoModal();
      }
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !photoModal.classList.contains('hidden')) {
        closePhotoModal();
      }
    });
  </script>
</body>
</html>