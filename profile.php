```php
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
$currentRole = '';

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

$userId = (int) $_SESSION['user_id'];

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $ageRaw = trim($_POST['age'] ?? '');
    $about = trim($_POST['about'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $login)) {
        $error = 'Логин должен содержать 3-30 символов: латинские буквы, цифры и _. ';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email.';
    } elseif ($firstName === '' || !preg_match('/^[\p{L}\s-]{2,80}$/u', $firstName)) {
        $error = 'Имя может содержать только буквы, пробел и дефис (2-80 символов).';
    } elseif ($lastName === '' || !preg_match('/^[\p{L}\s-]{2,80}$/u', $lastName)) {
        $error = 'Фамилия может содержать только буквы, пробел и дефис (2-80 символов).';
    } elseif ($middleName !== '' && !preg_match('/^[\p{L}\s-]{2,80}$/u', $middleName)) {
        $error = 'Отчество может содержать только буквы, пробел и дефис (2-80 символов).';
    } elseif ($ageRaw !== '' && (!ctype_digit($ageRaw) || (int) $ageRaw < 14 || (int) $ageRaw > 120)) {
        $error = 'Возраст должен быть от 14 до 120.';
    } elseif (mb_strlen($about) > 1000) {
        $error = 'Поле "О себе" не должно превышать 1000 символов.';
    } else {
        $existsStmt = $pdo->prepare(
            'SELECT id FROM users WHERE (login = :login OR email = :email) AND id <> :id LIMIT 1'
        );
        $existsStmt->execute([
            'login' => $login,
            'email' => $email,
            'id' => $userId,
        ]);

        if ($existsStmt->fetch()) {
            $error = 'Пользователь с таким логином или email уже существует.';
        } else {
            $photoPath = null;

            if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Ошибка при загрузке фотографии.';
                } elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
                    $error = 'Размер фотографии не должен превышать 5 МБ.';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($_FILES['photo']['tmp_name']);
                    $allowed = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                    ];

                    if (!isset($allowed[$mime])) {
                        $error = 'Допустимые форматы фото: JPG, PNG, WEBP.';
                    } else {
                        $uploadDir = __DIR__ . '/img/users';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0775, true);
                        }

                        $filename = 'user_' . $userId . '_' . time() . '.' . $allowed[$mime];
                        $fullPath = $uploadDir . '/' . $filename;

                        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $fullPath)) {
                            $error = 'Не удалось сохранить фотографию.';
                        } else {
                            $photoPath = 'img/users/' . $filename;
                        }
                    }
                }
            }

            if ($error === '') {
                $sql = 'UPDATE users
                        SET login = :login,
                            email = :email,
                            first_name = :first_name,
                            last_name = :last_name,
                            middle_name = :middle_name,
                            age = :age,
                            about = :about';

                if ($photoPath !== null) {
                    $sql .= ', photo_path = :photo_path';
                }

                $sql .= ' WHERE id = :id';

                $updateStmt = $pdo->prepare($sql);
                $params = [
                    'login' => $login,
                    'email' => $email,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'middle_name' => $middleName !== '' ? $middleName : null,
                    'age' => $ageRaw !== '' ? (int) $ageRaw : null,
                    'about' => $about !== '' ? $about : null,
                    'id' => $userId,
                ];

                if ($photoPath !== null) {
                    $params['photo_path'] = $photoPath;
                }

                $updateStmt->execute($params);
                $_SESSION['user_name'] = $firstName !== '' ? $firstName : $login;
                $success = 'Профиль успешно обновлен.';
            }
        }
    }
}

$user = null;
if ($pdo) {
    $userStmt = $pdo->prepare(
        'SELECT u.login, u.email, u.first_name, u.last_name, u.middle_name, u.age, u.about, u.photo_path, r.role_name
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         WHERE u.id = :id
         LIMIT 1'
    );
    $userStmt->execute(['id' => $userId]);
    $user = $userStmt->fetch();
    if ($user) {
        $currentRole = (string) $user['role_name'];
    }
}

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <meta name="theme-color" content="#fffbeb" />
  <title>Профиль | Лапа Надежды</title>
  <link rel="icon" type="image/png" href="img/favicon.png" />
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <style>
    * { -webkit-tap-highlight-color: transparent; }
    body { overflow-x: hidden; }
    #mobile-menu {
      transition: max-height 0.3s ease, opacity 0.3s ease, visibility 0.3s;
      max-height: 0;
      opacity: 0;
      visibility: hidden;
    }
    #mobile-menu.open {
      max-height: 400px;
      opacity: 1;
      visibility: visible;
    }
    @media (max-width: 767px) {
      input[type="file"] {
        padding-top: 0;
        padding-bottom: 0;
      }
    }
    @supports (padding-top: env(safe-area-inset-top)) {
      header { padding-top: env(safe-area-inset-top); }
      main  { padding-bottom: calc(14px + env(safe-area-inset-bottom)); }
    }
  </style>
</head>
<body class="bg-amber-50 text-stone-800">
  <header class="fixed inset-x-0 top-0 z-30 border-b border-amber-200 bg-amber-50/95 backdrop-blur-sm">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 md:px-6 md:py-4">
      <a href="index.php" class="text-xl font-bold tracking-tight text-orange-800 md:text-2xl">
        Лапа Надежды
      </a>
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
      <a href="index.php?action=logout"
         class="hidden rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100 lg:inline-flex">
        Выход
      </a>
      <button id="mobile-menu-button" class="rounded-md border border-amber-300 px-3 py-2 text-sm font-medium text-orange-800 lg:hidden">Меню</button>
    </div>
    <nav id="mobile-menu"
         class="border-t border-amber-200 bg-amber-50 lg:hidden"
         aria-label="Мобильное меню">
      <ul class="mx-auto grid max-w-6xl grid-cols-2 gap-1 px-4 py-3 text-sm font-medium text-stone-700 md:px-6">
        <li><a class="block rounded-lg py-2.5 pl-3 hover:bg-amber-100 hover:text-orange-700" href="animals.php">Животные</a></li>
        <li><a class="block rounded-lg py-2.5 pl-3 hover:bg-amber-100 hover:text-orange-700" href="help.php">Как помочь</a></li>
        <li><a class="block rounded-lg py-2.5 pl-3 hover:bg-amber-100 hover:text-orange-700" href="volunteer.php">Волонтерство</a></li>
        <li><a class="block rounded-lg py-2.5 pl-3 hover:bg-amber-100 hover:text-orange-700" href="news.php">Новости и статьи</a></li>
        <li><a class="block rounded-lg py-2.5 pl-3 hover:bg-amber-100 hover:text-orange-700" href="about.php">О нас</a></li>
        <li><a class="block rounded-lg py-2.5 pl-3 hover:bg-amber-100 hover:text-orange-700" href="contacts.php">Контакты</a></li>
        <li><a class="block rounded-lg py-2.5 pl-3 hover:bg-amber-100 hover:text-orange-700" href="faq.php">FAQ</a></li>
        <li class="col-span-2 mt-1">
          <a class="block rounded-lg bg-orange-700 py-2.5 text-center font-semibold text-white hover:bg-orange-800"
             href="index.php?action=logout">Выход</a>
        </li>
      </ul>
    </nav>
  </header>

  <main class="mx-auto max-w-6xl px-4 pb-14 pt-24 md:px-6 md:pt-28">
    <section class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm md:p-8">
      <div class="mb-5 flex flex-wrap items-center gap-3 md:gap-4">
        <img src="<?php echo h($user['photo_path'] ?: 'img/users/default.jpg'); ?>"
             alt="Фото профиля"
             class="h-16 w-16 rounded-full object-cover ring-1 ring-amber-200 md:h-20 md:w-20"
             onerror="this.onerror=null;this.src='img/users/default.jpg';" />
        <div>
          <h1 class="text-2xl font-bold text-orange-900 md:text-3xl">Мой профиль</h1>
          <p class="text-sm text-stone-600 md:text-base">Заполните данные профиля и добавьте фотографию.</p>
        </div>
      </div>

      <?php if ($currentRole === 'volunteer' || $currentRole === 'admin'): ?>
      <div class="mb-5 flex flex-col gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 md:flex-row md:gap-3 md:p-4">
        <a href="adoption-applications.php"
           class="rounded-lg border border-amber-300 bg-white px-4 py-2 text-center text-sm font-semibold text-orange-800 transition hover:bg-amber-100 md:text-left">
          Заявки на взятие питомцев
        </a>
        <?php if ($currentRole === 'admin'): ?>
          <a href="volunteer-applications.php"
             class="rounded-lg border border-amber-300 bg-white px-4 py-2 text-center text-sm font-semibold text-orange-800 transition hover:bg-amber-100 md:text-left">
            Заявки на волонтерство
          </a>
          <a href="users.php"
             class="rounded-lg border border-amber-300 bg-white px-4 py-2 text-center text-sm font-semibold text-orange-800 transition hover:bg-amber-100 md:text-left">
            Управление пользователями
          </a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <p class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 md:text-base"><?php echo h($error); ?></p>
      <?php endif; ?>
      <?php if ($success !== ''): ?>
        <p class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 md:text-base"><?php echo h($success); ?></p>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data"
            class="grid gap-4 md:grid-cols-2" novalidate>
        <label class="grid gap-1.5">
          <span class="text-sm font-medium md:text-base">Логин</span>
          <input name="login" type="text" required pattern="[A-Za-z0-9_]{3,30}"
                 value="<?php echo h((string) $user['login']); ?>"
                 class="w-full rounded-lg border border-amber-300 px-4 py-3 text-base outline-none transition focus:border-orange-500 focus:ring-1 focus:ring-orange-500" />
        </label>

        <label class="grid gap-1.5">
          <span class="text-sm font-medium md:text-base">Почта</span>
          <input name="email" type="email" readonly
                 value="<?php echo h((string) $user['email']); ?>"
                 class="w-full rounded-lg border border-amber-300 px-4 py-3 text-base outline-none transition cursor-not-allowed" />
        </label>

        <label class="grid gap-1.5">
          <span class="text-sm font-medium md:text-base">Имя</span>
          <input name="first_name" type="text" required
                 value="<?php echo h((string) ($user['first_name'] ?? '')); ?>"
                 class="w-full rounded-lg border border-amber-300 px-4 py-3 text-base outline-none transition focus:border-orange-500 focus:ring-1 focus:ring-orange-500" />
        </label>

        <label class="grid gap-1.5">
          <span class="text-sm font-medium md:text-base">Фамилия</span>
          <input name="last_name" type="text" required
                 value="<?php echo h((string) ($user['last_name'] ?? '')); ?>"
                 class="w-full rounded-lg border border-amber-300 px-4 py-3 text-base outline-none transition focus:border-orange-500 focus:ring-1 focus:ring-orange-500" />
        </label>

        <label class="grid gap-1.5">
          <span class="text-sm font-medium md:text-base">Отчество</span>
          <input name="middle_name" type="text"
                 value="<?php echo h((string) ($user['middle_name'] ?? '')); ?>"
                 class="w-full rounded-lg border border-amber-300 px-4 py-3 text-base outline-none transition focus:border-orange-500 focus:ring-1 focus:ring-orange-500" />
        </label>

        <label class="grid gap-1.5">
          <span class="text-sm font-medium md:text-base">Возраст</span>
          <input name="age" type="number" min="14" max="120"
                 value="<?php echo h($user['age'] !== null ? (string) $user['age'] : ''); ?>"
                 class="w-full rounded-lg border border-amber-300 px-4 py-3 text-base outline-none transition focus:border-orange-500 focus:ring-1 focus:ring-orange-500" />
        </label>

        <label class="grid gap-1.5 md:col-span-2">
          <span class="text-sm font-medium md:text-base">О себе</span>
          <textarea name="about" rows="4" maxlength="1000"
                    class="w-full rounded-lg border border-amber-300 px-4 py-3 text-base outline-none transition focus:border-orange-500 focus:ring-1 focus:ring-orange-500"><?php echo h((string) ($user['about'] ?? '')); ?></textarea>
        </label>

        <label class="grid gap-1.5 md:col-span-2">
          <span class="text-sm font-medium md:text-base">Фото профиля <span class="font-normal text-stone-500">(JPG, PNG, WEBP до 5 МБ)</span></span>
          <input name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                 class="w-full rounded-lg border border-amber-300 bg-white px-4 py-3 text-base file:mr-3 file:rounded-md file:border-0 file:bg-amber-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-orange-800" />
        </label>

        <div class="md:col-span-2">
          <button type="submit"
                  class="w-full rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800 active:scale-[0.98] md:w-auto md:active:scale-100">
            Сохранить изменения
          </button>
        </div>
      </form>
    </section>
  </main>

  <script>
    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');

    menuButton.addEventListener('click', () => {
      mobileMenu.classList.toggle('open');
    });

    document.addEventListener('click', (e) => {
      if (!mobileMenu.contains(e.target) && !menuButton.contains(e.target)) {
        mobileMenu.classList.remove('open');
      }
    });

    mobileMenu.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        mobileMenu.classList.remove('open');
      });
    });
  </script>
</body>
</html>
```