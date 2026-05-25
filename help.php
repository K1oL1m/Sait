<?php
session_start();

$dbHost = 'localhost';
$dbName = 'u204218_animal_volunteer_db';
$dbUser = 'u204218_root';
$dbPass = '1';

$pdo = null;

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
    $pdo = null;
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: help.php');
    exit;
}

$isAuthorized = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Как Помочь | Лапа Надежды</title>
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
          <li><a class="text-orange-800" href="help.php">Как помочь</a></li>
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
          <a href="help.php?action=logout" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100">Выход</a>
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
        <li><a class="block py-2 text-orange-800" href="help.php">Как помочь</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="volunteer.php">Волонтерство</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="news.php">Новости и статьи</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="about.php">О нас</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="contacts.php">Контакты</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="faq.php">FAQ</a></li>
        <?php if ($isAuthorized): ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="profile.php">Профиль</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="help.php?action=logout">Выход</a></li>
        <?php else: ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="login.php">Вход</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="register.php">Регистрация</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main class="mx-auto max-w-6xl px-6 pb-16 pt-28">
    <section class="relative overflow-hidden rounded-3xl border border-amber-200 bg-white shadow-sm">
      <img src="img/help-hero.jpg" alt="Помощь животным" class="h-80 w-full object-cover" onerror="this.onerror=null;this.src='https://images.pexels.com/photos/4588010/pexels-photo-4588010.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=900&w=1600';" />
      <div class="absolute inset-0 bg-gradient-to-r from-amber-50/90 via-amber-50/70 to-transparent"></div>
      <div class="absolute inset-0 flex items-end p-8 md:p-10">
        <div class="max-w-3xl">
          <h1 class="text-4xl font-bold text-orange-900 md:text-5xl">Как помочь движению</h1>
          <p class="mt-3 text-stone-700">Любая поддержка важна: от пачки корма до регулярного волонтерства. Выберите формат, который удобен именно вам.</p>
          <a href="volunteer-request.php" class="mt-6 inline-flex rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800">Стать волонтером</a>
        </div>
      </div>
    </section>

    <section class="mt-10 grid gap-8 lg:grid-cols-2">
      <div>
        <h2 class="text-3xl font-bold text-orange-900">Варианты помощи</h2>
        <div class="mt-5 space-y-4 text-stone-700">
          <p><span class="font-semibold text-stone-900">Финансовая поддержка:</span> пожертвования на лечение, стерилизацию, корм и передержки.</p>
          <p><span class="font-semibold text-stone-900">Вещи:</span> корм, пеленки, наполнители, переноски, миски, лекарства и аммуниция.</p>
          <p><span class="font-semibold text-stone-900">Услуги:</span> помощь фотографов, дизайнеров, водителей, ветеринаров, юристов.</p>
          <p><span class="font-semibold text-stone-900">Волонтерство:</span> участие в выездах, передержках, обработке заявок и мероприятиях.</p>
        </div>
      </div>
      <div class="rounded-2xl border border-amber-200 bg-white p-6 shadow-sm">
        <h3 class="text-2xl font-bold text-orange-900">Финансовая помощь</h3>
        <p class="mt-2 text-stone-700">Вы можете поддержать лечение и содержание подопечных переводом по номеру карты:</p>
        <div class="mt-4 rounded-xl bg-stone-900 px-5 py-4 text-center text-xl font-bold tracking-[0.2em] text-amber-50 md:text-2xl">
          <span id="card-number">2202 2043 5578 9012</span>
        </div>
        <button id="copy-card-btn" type="button" class="mt-4 rounded-lg border border-amber-300 px-4 py-2 text-sm font-semibold text-orange-800 transition hover:bg-amber-100">Скопировать номер карты</button>
        <p id="copy-card-status" class="mt-2 text-sm text-stone-500"></p>
      </div>
    </section>

    <section class="mt-10 grid gap-8 lg:grid-cols-2">
      <div>
        <h2 class="text-3xl font-bold text-orange-900">Список необходимых вещей</h2>
        <ul class="mt-5 space-y-2 text-stone-700">
          <li>Сухой и влажный корм для кошек и собак</li>
          <li>Пеленки и наполнитель для лотков</li>
          <li>Миски, поводки, ошейники, шлейки</li>
          <li>Переноски, пледы, лежанки</li>
          <li>Антисептики, одноразовые перчатки, расходники</li>
        </ul>
      </div>
      <div>
        <h2 class="text-3xl font-bold text-orange-900">Как привезти помощь</h2>
        <div class="mt-5 space-y-3 text-stone-700">
          <p>Согласуйте время и место передачи с координатором через страницу контактов.</p>
          <p>Если нужна транспортировка, укажите это заранее - мы постараемся помочь с логистикой.</p>
          <p>Для крупных партий помощи желательно заранее прислать список и фото.</p>
        </div>
        <a href="contacts.php" class="mt-5 inline-flex rounded-lg border border-amber-300 px-5 py-2.5 font-semibold text-orange-800 transition hover:bg-amber-100">Связаться с координатором</a>
      </div>
    </section>

    <section class="mt-10 rounded-2xl border border-amber-200 bg-white p-6 shadow-sm">
      <h2 class="text-3xl font-bold text-orange-900">Как стать волонтером</h2>
      <ol class="mt-5 grid gap-2 text-stone-700">
        <li>1. Нажмите кнопку "Стать волонтером".</li>
        <li>2. Заполните заявку с контактами и желаемой ролью.</li>
        <li>3. Дождитесь ответа координатора.</li>
        <li>4. Пройдите вводный инструктаж и присоединяйтесь к команде.</li>
      </ol>
      <a href="volunteer-request.php" class="mt-6 inline-flex rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800">Стать волонтером</a>
    </section>
  </main>

  <script>
    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    menuButton.addEventListener('click', () => {
      mobileMenu.classList.toggle('hidden');
    });

    const copyCardBtn = document.getElementById('copy-card-btn');
    const copyCardStatus = document.getElementById('copy-card-status');
    const cardNumber = document.getElementById('card-number').textContent;
    copyCardBtn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(cardNumber.replace(/\s+/g, ''));
        copyCardStatus.textContent = 'Номер карты скопирован.';
      } catch (e) {
        copyCardStatus.textContent = 'Не удалось скопировать автоматически. Скопируйте вручную.';
      }
    });
  </script>
</body>
</html>