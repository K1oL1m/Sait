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
$error = '';
$success = '';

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
    $error = 'Не удалось подключиться к базе данных. Проверьте настройки подключения.';
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: help.php');
    exit;
}

$roles = [];
if ($pdo) {
    $rolesStmt = $pdo->query('SELECT id, role_title FROM volunteer_roles ORDER BY role_title');
    $roles = $rolesStmt->fetchAll();
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $motivationText = trim($_POST['motivation_text'] ?? '');
    $targetRoleId = (int) ($_POST['target_volunteer_role_id'] ?? 0);
    $bestQualities = trim($_POST['best_qualities'] ?? '');
    $hoursPerWeek = trim($_POST['hours_per_week'] ?? '');

    if (!preg_match('/^\+?[0-9\s\-()]{10,20}$/', $phone)) {
        $error = 'Введите корректный номер телефона.';
    } elseif (mb_strlen($motivationText) < 20 || mb_strlen($motivationText) > 2000) {
        $error = 'Причина должна содержать от 20 до 2000 символов.';
    } elseif ($targetRoleId <= 0) {
        $error = 'Выберите роль волонтера.';
    } elseif (mb_strlen($bestQualities) < 5 || mb_strlen($bestQualities) > 500) {
        $error = 'Опишите лучшие качества (от 5 до 500 символов).';
    } elseif (!ctype_digit($hoursPerWeek) || (int) $hoursPerWeek < 1 || (int) $hoursPerWeek > 168) {
        $error = 'Укажите количество часов в неделю от 1 до 168.';
    } else {
        $insertStmt = $pdo->prepare(
            'INSERT INTO volunteer_applications (user_id, phone, motivation_text, target_volunteer_role_id, best_qualities, hours_per_week, status)
             VALUES (:user_id, :phone, :motivation_text, :target_role, :best_qualities, :hours_per_week, :status)'
        );
        $insertStmt->execute([
            'user_id' => (int) $_SESSION['user_id'],
            'phone' => $phone,
            'motivation_text' => $motivationText,
            'target_role' => $targetRoleId,
            'best_qualities' => $bestQualities,
            'hours_per_week' => (int) $hoursPerWeek,
            'status' => 'new',
        ]);
        $success = 'Заявка отправлена. Спасибо за желание помогать!';
    }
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
  <title>Заявка На Волонтерство | Лапа Надежды</title>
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
        <a href="profile.php" class="text-sm font-medium text-stone-700 transition hover:text-orange-700">Профиль</a>
        <a href="volunteer-request.php?action=logout" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100">Выход</a>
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
        <li><a class="block py-2 font-semibold text-orange-700" href="profile.php">Профиль</a></li>
        <li><a class="block py-2 font-semibold text-orange-700" href="volunteer-request.php?action=logout">Выход</a></li>
      </ul>
    </nav>
  </header>

  <main class="mx-auto max-w-4xl px-6 pb-16 pt-28">
    <section class="rounded-2xl border border-amber-200 bg-white p-6 shadow-sm md:p-8">
      <h1 class="text-3xl font-bold text-orange-900">Заявка на волонтерство</h1>
      <p class="mt-2 text-stone-700">Расскажите о себе и выберите роль. Координатор свяжется с вами после обработки анкеты.</p>

      <?php if ($error !== ''): ?>
        <p class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($error); ?></p>
      <?php endif; ?>
      <?php if ($success !== ''): ?>
        <p class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-700"><?php echo h($success); ?></p>
      <?php endif; ?>

      <form method="POST" class="mt-6 grid gap-4">
        <label class="grid gap-2">
          <span class="font-medium">Номер телефона</span>
          <input name="phone" type="tel" required placeholder="+7 (900) 000-00-00" class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500" />
        </label>
        <label class="grid gap-2">
          <span class="font-medium">Почему хотите стать волонтером</span>
          <textarea name="motivation_text" rows="4" required minlength="20" maxlength="2000" class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500"></textarea>
        </label>
        <label class="grid gap-2">
          <span class="font-medium">Желаемая роль волонтера</span>
          <select name="target_volunteer_role_id" required class="rounded-lg border border-amber-300 bg-white px-4 py-3 outline-none focus:border-orange-500">
            <option value="">Выберите роль</option>
            <?php foreach ($roles as $role): ?>
              <option value="<?php echo (int) $role['id']; ?>"><?php echo h($role['role_title']); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="grid gap-2">
          <span class="font-medium">Лучшие качества</span>
          <textarea name="best_qualities" rows="3" required minlength="5" maxlength="500" class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500"></textarea>
        </label>
        <label class="grid gap-2">
          <span class="font-medium">Сколько часов в неделю можете уделять</span>
          <input name="hours_per_week" type="number" min="1" max="168" required class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500" />
        </label>
        <div>
          <button type="submit" class="rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800">Отправить заявку</button>
        </div>
      </form>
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