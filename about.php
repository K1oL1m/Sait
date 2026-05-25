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
    header('Location: about.php');
    exit;
}

$isAuthorized = !empty($_SESSION['user_id']);

$team = [];
$metrics = [
    'animals_total' => 0,
    'approved_adoptions' => 0,
    'active_volunteers' => 0,
    'total_comments' => 0,
    'gratitudes_total' => 0,
];

if ($pdo) {
    $teamStmt = $pdo->query(
        'SELECT u.first_name, u.last_name, u.about, u.photo_path, vr.role_title
         FROM users u
         INNER JOIN volunteer_roles vr ON vr.id = u.volunteer_role_id
         ORDER BY u.first_name, u.last_name'
    );
    $team = $teamStmt->fetchAll();

    $metrics['animals_total'] = (int) $pdo->query('SELECT COUNT(*) FROM animals')->fetchColumn();
    $metrics['approved_adoptions'] = (int) $pdo->query("SELECT COUNT(*) FROM adoption_applications WHERE status = 'approved'")->fetchColumn();
    $metrics['active_volunteers'] = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE volunteer_role_id IS NOT NULL')->fetchColumn();
    $metrics['total_comments'] = (int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn();
    $metrics['gratitudes_total'] = (int) $pdo->query('SELECT COUNT(*) FROM gratitudes')->fetchColumn();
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
  <title>О Нас | Лапа Надежды</title>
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
          <li><a class="text-orange-800" href="about.php">О нас</a></li>
          <li><a class="transition hover:text-orange-700" href="contacts.php">Контакты</a></li>
          <li><a class="transition hover:text-orange-700" href="faq.php">FAQ</a></li>
        </ul>
      </nav>
      <div class="hidden items-center gap-3 lg:flex">
        <?php if ($isAuthorized): ?>
          <a href="profile.php" class="text-sm font-medium text-stone-700 transition hover:text-orange-700">Профиль</a>
          <a href="about.php?action=logout" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100">Выход</a>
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
        <li><a class="block py-2 text-orange-800" href="about.php">О нас</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="contacts.php">Контакты</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="faq.php">FAQ</a></li>
        <?php if ($isAuthorized): ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="profile.php">Профиль</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="about.php?action=logout">Выход</a></li>
        <?php else: ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="login.php">Вход</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="register.php">Регистрация</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main class="mx-auto max-w-6xl px-6 pb-16 pt-28">
    <?php if ($dbError !== ''): ?>
      <p class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($dbError); ?></p>
    <?php endif; ?>

    <section class="rounded-3xl border border-amber-200 bg-white p-8 shadow-sm">
      <h1 class="text-4xl font-bold text-orange-900">О движении</h1>
      <p class="mt-4 max-w-4xl text-stone-700">Лапа Надежды появилась как инициативная группа волонтеров, которые начали помогать бездомным животным в своем районе. Со временем к нам присоединились кураторы, ветеринары, фотографы и партнеры. Сегодня мы системно сопровождаем животных: от спасения и лечения до поиска новой семьи.</p>
      <div class="mt-6 grid gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4"><p class="text-sm text-stone-500">Подопечных в базе</p><p class="text-2xl font-bold text-orange-900"><?php echo (int) $metrics['animals_total']; ?></p></div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4"><p class="text-sm text-stone-500">Успешных пристройств</p><p class="text-2xl font-bold text-orange-900"><?php echo (int) $metrics['approved_adoptions']; ?></p></div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4"><p class="text-sm text-stone-500">Активных волонтеров</p><p class="text-2xl font-bold text-orange-900"><?php echo (int) $metrics['active_volunteers']; ?></p></div>
      </div>
    </section>

    <section class="mt-10">
      <h2 class="text-3xl font-bold text-orange-900">История движения</h2>
      <div class="mt-5 grid gap-4 text-stone-700">
        <p><span class="font-semibold text-stone-900">2021:</span> движение началось с небольшой группы волонтеров, которые ежедневно выезжали по обращениям жителей. Мы брали животных с улиц, организовывали экстренные передержки и искали первых партнеров среди ветеринарных клиник.</p>
        <p><span class="font-semibold text-stone-900">2022:</span> оформили постоянный волонтерский штаб, запустили систему кураторства и базу подопечных. Появились регулярные маршруты транспортировки животных на осмотры, вакцинацию и стерилизацию.</p>
        <p><span class="font-semibold text-stone-900">2023:</span> стали проводить городские мероприятия по пристройству и просветительские встречи о гуманном отношении к животным. Запустили открытые обучающие встречи для новых волонтеров.</p>
        <p><span class="font-semibold text-stone-900">2024:</span> расширили сеть передержек, усилили направление реабилитации сложных подопечных и внедрили единый стандарт сопровождения животного от спасения до передачи в семью.</p>
        <p><span class="font-semibold text-stone-900">2025:</span> увеличили количество партнеров и поставщиков помощи, сделали регулярные публичные отчеты по сборам и расходам, а также укрепили направление медиа-поддержки.</p>
        <p><span class="font-semibold text-stone-900">2026:</span> работаем как устойчивое сообщество волонтеров, кураторов и специалистов. Главная цель остается неизменной: помогать животным безопасно проходить путь от улицы к дому.</p>
      </div>
    </section>

    <section class="mt-10">
      <h2 class="text-3xl font-bold text-orange-900">Команда</h2>
      <p class="mt-3 text-stone-700">Наша команда волонтеров и кураторов.</p>
      <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <?php if (count($team) === 0): ?>
          <p class="text-stone-600">Пока нет данных о волонтерах.</p>
        <?php else: ?>
          <?php foreach ($team as $member): ?>
            <article class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
              <div class="flex items-center gap-3">
                <img src="<?php echo h($member['photo_path'] ?: 'img/users/default.jpg'); ?>" alt="Фото волонтера" class="h-14 w-14 rounded-full object-cover ring-1 ring-amber-200" onerror="this.onerror=null;this.src='img/users/default.jpg';" />
                <div>
                  <p class="font-semibold text-stone-900"><?php echo h(trim($member['first_name'] . ' ' . $member['last_name'])); ?></p>
                  <p class="text-sm text-stone-500"><?php echo h($member['role_title']); ?></p>
                </div>
              </div>
              <?php if (!empty($member['about'])): ?>
                <p class="mt-3 text-sm text-stone-700"><?php echo h($member['about']); ?></p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <section class="mt-10 grid gap-8 lg:grid-cols-2">
      <div>
        <h2 class="text-3xl font-bold text-orange-900">Отчеты о деятельности</h2>
        <div class="mt-5 grid gap-3">
          <div class="rounded-xl border border-amber-200 bg-white p-4 shadow-sm">
            <p class="text-sm text-stone-500">Подопечные в сопровождении</p>
            <p class="text-2xl font-bold text-orange-900"><?php echo (int) $metrics['animals_total']; ?></p>
          </div>
          <div class="rounded-xl border border-amber-200 bg-white p-4 shadow-sm">
            <p class="text-sm text-stone-500">Поддержка от сообщества</p>
            <p class="text-2xl font-bold text-orange-900"><?php echo (int) $metrics['total_comments']; ?> отзывов и <?php echo (int) $metrics['gratitudes_total']; ?> благодарностей</p>
          </div>
          <div class="rounded-xl border border-amber-200 bg-white p-4 shadow-sm text-stone-700">
            <p class="font-semibold text-stone-900">Что входит в отчеты:</p>
            <p class="mt-2">Количество спасенных животных, этапы лечения, передержки, пристройства, а также статус открытых заявок на помощь и волонтерство.</p>
          </div>
          <p class="text-stone-700">Подробные публикации с историями подопечных и итогами мероприятий размещаются в разделе новостей.</p>
        </div>
      </div>
      <div>
        <h2 class="text-3xl font-bold text-orange-900">Финансовая прозрачность</h2>
        <div class="mt-5 rounded-2xl border border-amber-200 bg-white p-5 shadow-sm text-stone-700">
          <p class="font-semibold text-stone-900">Как мы ведем финансовую отчетность:</p>
          <p class="mt-2">Каждый сбор фиксируется с целью, датой запуска и статусом. После закрытия сборов публикуем итоговую сводку с основными статьями расходов.</p>
          <div class="mt-4 grid gap-2 text-sm">
            <p>1. Лечение и диагностика: осмотры, анализы, операции, препараты.</p>
            <p>2. Содержание: корм, наполнитель, аммуниция, расходные материалы.</p>
            <p>3. Передержка и транспорт: оплата временного размещения и перевозок.</p>
            <p>4. Целевые заявки: отдельные сборы на конкретных животных и срочные случаи.</p>
          </div>
          <p class="mt-4 text-sm text-stone-500">Промежуточные и итоговые отчеты публикуются ежемесячно в новостях, чтобы каждый участник видел путь помощи от сбора до результата.</p>
        </div>
      </div>
    </section>

    <section class="mt-10">
      <h2 class="text-3xl font-bold text-orange-900">Партнеры и спонсоры</h2>
      <div class="mt-5 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
        <article class="rounded-xl border border-amber-300 border-dashed p-4">
          <div class="aspect-square rounded-lg bg-amber-100/60">
            <img src="img/partners/partner1.jpg" alt="Логотип партнера 1" class="h-full w-full object-contain p-2" onerror="this.style.display='none'; this.parentElement.innerHTML='<span class=\'flex h-full items-center justify-center text-sm font-semibold text-stone-500\'>Логотип партнера 1</span>';" />
          </div>
        </article>
        <article class="rounded-xl border border-amber-300 border-dashed p-4">
          <div class="aspect-square rounded-lg bg-amber-100/60">
            <img src="img/partners/partner2.jpg" alt="Логотип партнера 2" class="h-full w-full object-contain p-2" onerror="this.style.display='none'; this.parentElement.innerHTML='<span class=\'flex h-full items-center justify-center text-sm font-semibold text-stone-500\'>Логотип партнера 2</span>';" />
          </div>
        </article>
        <article class="rounded-xl border border-amber-300 border-dashed p-4">
          <div class="aspect-square rounded-lg bg-amber-100/60">
            <img src="img/partners/partner3.jpg" alt="Логотип партнера 3" class="h-full w-full object-contain p-2" onerror="this.style.display='none'; this.parentElement.innerHTML='<span class=\'flex h-full items-center justify-center text-sm font-semibold text-stone-500\'>Логотип партнера 3</span>';" />
          </div>
        </article>
        <article class="rounded-xl border border-amber-300 border-dashed p-4">
          <div class="aspect-square rounded-lg bg-amber-100/60">
            <img src="img/partners/partner4.jpg" alt="Логотип партнера 4" class="h-full w-full object-contain p-2" onerror="this.style.display='none'; this.parentElement.innerHTML='<span class=\'flex h-full items-center justify-center text-sm font-semibold text-stone-500\'>Логотип партнера 4</span>';" />
          </div>
        </article>
      </div>
    </section>
  </main>

  <script>
    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    menuButton.addEventListener('click', () => {
      mobileMenu.classList.toggle('hidden');
    });
  </script>
</body>
</html>
