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
    header('Location: animals.php');
    exit;
}

$canManage = false;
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
    $canManage = in_array($roleName, ['admin', 'volunteer'], true);
}

if (!$canManage) {
    header('Location: animals.php');
    exit;
}

$animalTypes = [];
if ($pdo) {
    $typeStmt = $pdo->query('SELECT id, type_name FROM animal_types ORDER BY type_name');
    $animalTypes = $typeStmt->fetchAll();
}

$editingId = (int) ($_GET['edit'] ?? 0);
$editingAnimal = null;

if ($pdo && $editingId > 0) {
    $editStmt = $pdo->prepare('SELECT * FROM animals WHERE id = :id LIMIT 1');
    $editStmt->execute(['id' => $editingId]);
    $editingAnimal = $editStmt->fetch();
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $delStmt = $pdo->prepare('DELETE FROM animals WHERE id = :id LIMIT 1');
            $delStmt->execute(['id' => $id]);
            header('Location: animal-manage.php');
            exit;
        }
    }

    if ($formType === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $ageRaw = trim($_POST['age'] ?? '');
        $rescueInfo = trim($_POST['rescue_info'] ?? '');
        $petInfo = trim($_POST['pet_info'] ?? '');
        $animalTypeId = (int) ($_POST['animal_type_id'] ?? 0);
        $conditionStatus = trim($_POST['condition_status'] ?? '');
        $size = trim($_POST['size'] ?? '');

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $error = 'Имя питомца должно быть от 2 до 120 символов.';
        } elseif ($ageRaw !== '' && (!ctype_digit($ageRaw) || (int) $ageRaw > 60)) {
            $error = 'Возраст должен быть числом от 0 до 60.';
        } elseif ($rescueInfo === '') {
            $error = 'Поле "Информация спасения" обязательно.';
        } elseif ($animalTypeId <= 0) {
            $error = 'Выберите вид животного.';
        } elseif ($conditionStatus === '') {
            $error = 'Укажите состояние животного.';
        } elseif (!in_array($size, ['small', 'medium', 'large'], true)) {
            $error = 'Выберите корректный размер.';
        } else {
            $photoPath = null;

            if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Ошибка загрузки фотографии.';
                } elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
                    $error = 'Размер фотографии не должен превышать 5 МБ.';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($_FILES['photo']['tmp_name']);
                    $allowed = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp',
                    ];

                    if (!isset($allowed[$mime])) {
                        $error = 'Допустимые форматы: JPG, PNG, WEBP.';
                    } else {
                        $uploadDir = __DIR__ . '/img/animals';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0775, true);
                        }
                        $filename = 'animal_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
                        $fullPath = $uploadDir . '/' . $filename;
                        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $fullPath)) {
                            $error = 'Не удалось сохранить файл.';
                        } else {
                            $photoPath = 'img/animals/' . $filename;
                        }
                    }
                }
            }

            if ($error === '') {
                if ($id > 0) {
                    $sql = 'UPDATE animals SET
                            name = :name,
                            age = :age,
                            rescue_info = :rescue_info,
                            pet_info = :pet_info,
                            animal_type_id = :animal_type_id,
                            condition_status = :condition_status,
                            size = :size';
                    if ($photoPath !== null) {
                        $sql .= ', photo_path = :photo_path';
                    }
                    $sql .= ' WHERE id = :id';

                    $stmt = $pdo->prepare($sql);
                    $params = [
                        'name'             => $name,
                        'age'              => $ageRaw !== '' ? (int) $ageRaw : null,
                        'rescue_info'      => $rescueInfo,
                        'pet_info'         => $petInfo !== '' ? $petInfo : null,
                        'animal_type_id'   => $animalTypeId,
                        'condition_status' => $conditionStatus,
                        'size'             => $size,
                        'id'               => $id,
                    ];
                    if ($photoPath !== null) {
                        $params['photo_path'] = $photoPath;
                    }
                    $stmt->execute($params);
                    header('Location: animal-manage.php?saved=1');
                    exit;
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO animals (photo_path, name, age, rescue_info, pet_info, animal_type_id, condition_status, size)
                         VALUES (:photo_path, :name, :age, :rescue_info, :pet_info, :animal_type_id, :condition_status, :size)'
                    );
                    $stmt->execute([
                        'photo_path'       => $photoPath ?: 'img/animals/default.jpg',
                        'name'             => $name,
                        'age'              => $ageRaw !== '' ? (int) $ageRaw : null,
                        'rescue_info'      => $rescueInfo,
                        'pet_info'         => $petInfo !== '' ? $petInfo : null,
                        'animal_type_id'   => $animalTypeId,
                        'condition_status' => $conditionStatus,
                        'size'             => $size,
                    ]);
                    header('Location: animal-manage.php?created=1');
                    exit;
                }
            }
        }
    }
}

$animals = [];
if ($pdo) {
    $animalsStmt = $pdo->query(
        'SELECT a.id, a.name, a.age, a.condition_status, a.size, a.photo_path, t.type_name
         FROM animals a
         INNER JOIN animal_types t ON t.id = a.animal_type_id
         ORDER BY a.created_at DESC'
    );
    $animals = $animalsStmt->fetchAll();
}

if (isset($_GET['saved'])) {
    $success = 'Карточка питомца обновлена.';
}
if (isset($_GET['created'])) {
    $success = 'Карточка питомца создана.';
}

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function size_ru(string $size): string {
    if ($size === 'small')  return 'Маленький';
    if ($size === 'medium') return 'Средний';
    if ($size === 'large')  return 'Большой';
    return $size;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Управление питомцами | Лапа Надежды</title>
  <link rel="icon" type="image/png" href="img/favicon.png" />
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <style>
    /* ─── Дополнительные мобильные стили ─── */

    /* Увеличиваем тапабельные зоны на мобильных */
    @media (max-width: 1023px) {
      /* Шапка: убираем лишние отступы, логотип чуть меньше */
      header .max-w-6xl {
        padding-left: 1rem;
        padding-right: 1rem;
      }

      /* Главный контент */
      main {
        padding-left: 1rem !important;
        padding-right: 1rem !important;
        padding-top: 5rem !important; /* компенсируем фиксированную шапку */
      }

      /* Заголовок страницы */
      main > section:first-child h1 {
        font-size: 1.75rem !important;
        line-height: 2rem !important;
      }

      /* Форма: одна колонка на мобильных */
      .form-grid {
        grid-template-columns: 1fr !important;
      }

      /* Поля ввода — крупнее для пальцев */
      input[type="text"],
      input[type="number"],
      input[type="file"],
      select,
      textarea {
        font-size: 1rem;
        min-height: 2.75rem;
      }

      /* Кнопки действий — на всю ширину */
      .action-buttons {
        flex-direction: column !important;
      }
      .action-buttons > * {
        width: 100% !important;
        text-align: center !important;
      }

      /* Карточки животных — вертикально на узких экранах */
      .animal-card {
        flex-direction: column !important;
        align-items: flex-start !important;
      }
      .animal-card img {
        width: 100% !important;
        height: 12rem !important;
        border-radius: 0.75rem;
      }
      .animal-card .card-actions {
        display: flex;
        width: 100%;
        gap: 0.5rem;
      }
      .animal-card .card-actions a,
      .animal-card .card-actions button {
        flex: 1;
        text-align: center;
        padding-top: 0.625rem;
        padding-bottom: 0.625rem;
      }

      /* Фото-превью при редактировании */
      .current-photo img {
        width: 100% !important;
        height: auto !important;
        max-height: 16rem;
        object-fit: cover;
      }
    }

    /* Очень маленькие экраны (≤ 380 px) */
    @media (max-width: 380px) {
      main > section:first-child h1 {
        font-size: 1.4rem !important;
      }
      .animal-card img {
        height: 10rem !important;
      }
    }
  </style>
</head>
<body class="bg-amber-50 text-stone-800">

  <!-- ════════════════ ШАПКА (не тронута) ════════════════ -->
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
        <a href="profile.php" class="text-sm font-medium text-stone-700 transition hover:text-orange-700">Профиль</a>
        <a href="animal-manage.php?action=logout" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100">Выход</a>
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
        <li><a class="block py-2 font-semibold text-orange-700" href="profile.php">Профиль</a></li>
        <li><a class="block py-2 font-semibold text-orange-700" href="animal-manage.php?action=logout">Выход</a></li>
      </ul>
    </nav>
  </header>
  <!-- ════════════════ / ШАПКА ════════════════ -->

  <main class="mx-auto max-w-6xl px-6 pb-16 pt-28">

    <section>
      <h1 class="text-4xl font-bold text-orange-900">Управление карточками питомцев</h1>
      <p class="mt-3 text-stone-700">Добавляйте, редактируйте и удаляйте карточки животных.</p>
    </section>

    <?php if ($error !== ''): ?>
      <p class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($error); ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
      <p class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-700"><?php echo h($success); ?></p>
    <?php endif; ?>

    <!-- ════ ФОРМА ДОБАВЛЕНИЯ / РЕДАКТИРОВАНИЯ ════ -->
    <section class="mt-8 rounded-2xl border border-amber-200 bg-white p-4 shadow-sm sm:p-6">
      <h2 class="text-2xl font-bold text-orange-900">
        <?php echo $editingAnimal ? 'Редактирование питомца' : 'Добавление питомца'; ?>
      </h2>

      <form method="POST" enctype="multipart/form-data"
            class="mt-4 grid gap-4 form-grid md:grid-cols-2">
        <input type="hidden" name="form_type" value="save" />
        <input type="hidden" name="id" value="<?php echo (int) ($editingAnimal['id'] ?? 0); ?>" />

        <!-- Имя -->
        <label class="grid gap-1.5">
          <span class="text-sm font-semibold text-stone-700">Имя питомца</span>
          <input name="name" type="text" required
                 value="<?php echo h((string) ($editingAnimal['name'] ?? '')); ?>"
                 class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500" />
        </label>

        <!-- Возраст -->
        <label class="grid gap-1.5">
          <span class="text-sm font-semibold text-stone-700">Возраст</span>
          <input name="age" type="number" min="0" max="60"
                 value="<?php echo h(isset($editingAnimal['age']) && $editingAnimal['age'] !== null ? (string) $editingAnimal['age'] : ''); ?>"
                 class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500" />
        </label>

        <!-- Вид -->
        <label class="grid gap-1.5">
          <span class="text-sm font-semibold text-stone-700">Вид животного</span>
          <select name="animal_type_id" required
                  class="rounded-lg border border-amber-300 bg-white px-4 py-3 outline-none focus:border-orange-500">
            <option value="">Выберите вид</option>
            <?php foreach ($animalTypes as $type): ?>
              <option value="<?php echo (int) $type['id']; ?>"
                <?php echo isset($editingAnimal['animal_type_id']) && (int) $editingAnimal['animal_type_id'] === (int) $type['id'] ? 'selected' : ''; ?>>
                <?php echo h($type['type_name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <!-- Размер -->
        <label class="grid gap-1.5">
          <span class="text-sm font-semibold text-stone-700">Размер</span>
          <select name="size" required
                  class="rounded-lg border border-amber-300 bg-white px-4 py-3 outline-none focus:border-orange-500">
            <option value="small"  <?php echo isset($editingAnimal['size']) && $editingAnimal['size'] === 'small'  ? 'selected' : ''; ?>>Маленький</option>
            <option value="medium" <?php echo isset($editingAnimal['size']) && $editingAnimal['size'] === 'medium' ? 'selected' : ''; ?>>Средний</option>
            <option value="large"  <?php echo isset($editingAnimal['size']) && $editingAnimal['size'] === 'large'  ? 'selected' : ''; ?>>Большой</option>
          </select>
        </label>

        <!-- Состояние — на всю ширину -->
        <label class="grid gap-1.5 md:col-span-2">
          <span class="text-sm font-semibold text-stone-700">Состояние животного</span>
          <input name="condition_status" type="text" required
                 value="<?php echo h((string) ($editingAnimal['condition_status'] ?? '')); ?>"
                 class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500" />
        </label>

        <!-- Информация спасения -->
        <label class="grid gap-1.5 md:col-span-2">
          <span class="text-sm font-semibold text-stone-700">Информация спасения</span>
          <textarea name="rescue_info" rows="3" required
                    class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500"><?php echo h((string) ($editingAnimal['rescue_info'] ?? '')); ?></textarea>
        </label>

        <!-- Информация о питомце -->
        <label class="grid gap-1.5 md:col-span-2">
          <span class="text-sm font-semibold text-stone-700">Информация о питомце (поведение, привычки, особенности)</span>
          <textarea name="pet_info" rows="4"
                    class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500"><?php echo h((string) ($editingAnimal['pet_info'] ?? '')); ?></textarea>
        </label>

        <!-- Текущее фото -->
        <?php if ($editingAnimal && !empty($editingAnimal['photo_path'])): ?>
          <div class="current-photo md:col-span-2">
            <p class="mb-2 text-sm font-semibold text-stone-700">Текущая фотография</p>
            <img src="<?php echo h($editingAnimal['photo_path']); ?>"
                 alt="Текущее фото питомца"
                 class="h-44 w-64 rounded-xl object-cover ring-1 ring-amber-200"
                 onerror="this.onerror=null;this.src='img/animals/default.jpg';" />
          </div>
        <?php endif; ?>

        <!-- Загрузка фото -->
        <label class="grid gap-1.5 md:col-span-2">
          <span class="text-sm font-semibold text-stone-700">Фото (JPG, PNG, WEBP, до 5 МБ)</span>
          <input name="photo" type="file"
                 accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                 class="rounded-lg border border-amber-300 bg-white px-4 py-3
                        file:mr-3 file:rounded-md file:border-0 file:bg-amber-100
                        file:px-3 file:py-2 file:text-sm file:font-semibold file:text-orange-800
                        w-full" />
        </label>

        <!-- Кнопки -->
        <div class="md:col-span-2 flex flex-wrap gap-3 action-buttons">
          <button type="submit"
                  class="rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800 active:bg-orange-900">
            <?php echo $editingAnimal ? 'Сохранить изменения' : 'Добавить питомца'; ?>
          </button>
          <?php if ($editingAnimal): ?>
            <a href="animal-manage.php"
               class="rounded-lg border border-amber-300 px-6 py-3 font-semibold text-orange-800 transition hover:bg-amber-100 text-center">
              Отмена редактирования
            </a>
          <?php endif; ?>
        </div>
      </form>
    </section>
    <!-- ════ / ФОРМА ════ -->

    <!-- ════ СПИСОК ЖИВОТНЫХ ════ -->
    <section class="mt-8 space-y-4">
      <?php foreach ($animals as $animal): ?>
        <article class="animal-card flex flex-wrap items-center gap-4 rounded-2xl border border-amber-200 bg-white p-4 shadow-sm">

          <img src="<?php echo h($animal['photo_path'] ?: 'img/animals/default.jpg'); ?>"
               alt="<?php echo h($animal['name']); ?>"
               class="h-20 w-20 flex-shrink-0 rounded-lg object-cover"
               onerror="this.onerror=null;this.src='img/animals/default.jpg';" />

          <div class="min-w-0 flex-1">
            <p class="truncate font-semibold text-stone-900"><?php echo h($animal['name']); ?></p>
            <p class="mt-0.5 text-sm leading-snug text-stone-500">
              <?php echo h($animal['type_name']); ?>,
              <?php echo h(size_ru($animal['size'])); ?>,
              <?php echo h($animal['condition_status']); ?>
            </p>
          </div>

          <!-- Кнопки карточки -->
          <div class="card-actions flex gap-2 flex-wrap">
            <a href="animal-manage.php?edit=<?php echo (int) $animal['id']; ?>"
               class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-semibold text-orange-800 transition hover:bg-amber-100 whitespace-nowrap">
              Редактировать
            </a>
            <form method="POST" onsubmit="return confirm('Удалить карточку питомца?');">
              <input type="hidden" name="form_type" value="delete" />
              <input type="hidden" name="id" value="<?php echo (int) $animal['id']; ?>" />
              <button type="submit"
                      class="rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 whitespace-nowrap w-full">
                Удалить
              </button>
            </form>
          </div>

        </article>
      <?php endforeach; ?>
    </section>
    <!-- ════ / СПИСОК ════ -->

  </main>

  <script>
    // Кнопка мобильного меню — не тронута
    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    menuButton.addEventListener('click', () => {
      mobileMenu.classList.toggle('hidden');
    });
  </script>
</body>
</html>
