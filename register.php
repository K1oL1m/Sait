<?php
session_start();

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$dbHost = 'localhost';
$dbName = 'u204218_animal_volunteer_db';
$dbUser = 'u204218_root';
$dbPass = '1';

$error = '';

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
    $error = 'Не удалось подключиться к базе данных. Проверьте настройки подключения.';
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $firstName = $login;
    $lastName = '-';

    if ($login === '' || $email === '' || $password === '') {
        $error = 'Заполните обязательные поля регистрации.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Некорректный формат email.';
    } else {
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE login = :login OR email = :email LIMIT 1');
        $checkStmt->execute(['login' => $login, 'email' => $email]);

        if ($checkStmt->fetch()) {
            $error = 'Пользователь с таким логином или почтой уже существует.';
        } else {
            $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE role_name = 'user' LIMIT 1");
            $roleStmt->execute();
            $roleId = $roleStmt->fetchColumn() ?: 1;

            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $insertStmt = $pdo->prepare(
                'INSERT INTO users (login, email, password_hash, first_name, last_name, middle_name, age, about, role_id, photo_path, volunteer_role_id)
                 VALUES (:login, :email, :password_hash, :first_name, :last_name, :middle_name, :age, :about, :role_id, :photo_path, :volunteer_role_id)'
            );

            $insertStmt->execute([
                'login' => $login,
                'email' => $email,
                'password_hash' => $passwordHash,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'middle_name' => null,
                'age' => null,
                'about' => null,
                'role_id' => $roleId,
                'photo_path' => 'img/users/default.jpg',
                'volunteer_role_id' => null,
            ]);

            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            $_SESSION['user_name'] = $firstName;
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Регистрация | Лапа Надежды</title>
  <link rel="icon" type="image/png" href="img/favicon.png" />
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-amber-50 text-stone-800">
  <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
    <div class="absolute -left-24 top-20 h-72 w-72 rounded-full bg-orange-200/40 blur-3xl"></div>
    <div class="absolute -right-24 bottom-10 h-80 w-80 rounded-full bg-amber-300/30 blur-3xl"></div>
  </div>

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
      </ul>
    </nav>
  </header>

  <main class="mx-auto flex min-h-screen max-w-6xl items-center justify-center px-6 pt-28 pb-10">
    <form method="POST" class="w-full max-w-xl rounded-2xl border border-amber-200 bg-white/95 p-6 shadow-sm backdrop-blur-sm">
      <p class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-orange-800">Новый участник</p>
      <h1 class="text-3xl font-bold text-orange-900">Регистрация</h1>
      <p class="mt-2 text-sm text-stone-600">На этом шаге нужны только логин, пароль и почта. Остальные данные заполняются в профиле.</p>
      <?php if ($error !== ''): ?>
        <p class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
      <?php endif; ?>
      <div class="mt-4 grid gap-4">
        <label class="grid gap-2">
          <span class="font-medium">Логин</span>
          <input name="login" type="text" required class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500" />
        </label>
        <label class="grid gap-2">
          <span class="font-medium">Пароль</span>
          <input name="password" type="password" required class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500" />
        </label>
        <label class="grid gap-2">
          <span class="font-medium">Почта</span>
          <input name="email" type="email" required class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500" />
        </label>
      </div>
      <button type="submit" class="mt-6 rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800">Зарегистрироваться</button>
      <p class="mt-4 text-sm text-stone-600">Уже есть аккаунт? <a href="login.php" class="font-semibold text-orange-800 hover:text-orange-900">Войти</a></p>
    </form>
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