<?php
session_start();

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

$isAuthorized = !empty($_SESSION['user_id']);
$canModerateGratitudes = false;

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: volunteer.php');
    exit;
}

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
    $canModerateGratitudes = in_array($roleName, ['admin', 'volunteer'], true);
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'add_gratitude') {
        if (!$isAuthorized) {
            $flash = ['type' => 'error', 'text' => 'Чтобы оставить благодарность, войдите в аккаунт.'];
        } else {
            $infoText = trim($_POST['info_text'] ?? '');

            if (mb_strlen($infoText) < 10 || mb_strlen($infoText) > 2000) {
                $flash = ['type' => 'error', 'text' => 'Текст благодарности должен быть от 10 до 2000 символов.'];
            } else {
                $photoPath = null;

                if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                    if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                        $flash = ['type' => 'error', 'text' => 'Ошибка при загрузке фотографии.'];
                    } elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
                        $flash = ['type' => 'error', 'text' => 'Размер фотографии не должен превышать 5 МБ.'];
                    } else {
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($_FILES['photo']['tmp_name']);
                        $allowed = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp',
                        ];

                        if (!isset($allowed[$mime])) {
                            $flash = ['type' => 'error', 'text' => 'Допустимые форматы: JPG, PNG, WEBP.'];
                        } else {
                            $uploadDir = __DIR__ . '/img/gratitudes';
                            if (!is_dir($uploadDir)) {
                                mkdir($uploadDir, 0775, true);
                            }

                            $filename = 'gratitude_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
                            $fullPath = $uploadDir . '/' . $filename;
                            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $fullPath)) {
                                $flash = ['type' => 'error', 'text' => 'Не удалось сохранить фотографию.'];
                            } else {
                                $photoPath = 'img/gratitudes/' . $filename;
                            }
                        }
                    }
                }

                if ($flash['text'] === '') {
                    $insertStmt = $pdo->prepare(
                        'INSERT INTO gratitudes (gratitude_date, info_text, photo_path, user_id)
                         VALUES (CURDATE(), :info_text, :photo_path, :user_id)'
                    );
                    $insertStmt->execute([
                        'info_text' => $infoText,
                        'photo_path' => $photoPath,
                        'user_id' => (int) $_SESSION['user_id'],
                    ]);
                    header('Location: volunteer.php#gratitudes');
                    exit;
                }
            }
        }
    }

    if ($formType === 'delete_gratitude') {
        if (!$canModerateGratitudes) {
            $flash = ['type' => 'error', 'text' => 'Удаление благодарностей доступно только волонтерам и администраторам.'];
        } else {
            $gratitudeId = (int) ($_POST['gratitude_id'] ?? 0);
            if ($gratitudeId > 0) {
                $deleteStmt = $pdo->prepare('DELETE FROM gratitudes WHERE id = :id LIMIT 1');
                $deleteStmt->execute(['id' => $gratitudeId]);
            }
            header('Location: volunteer.php#gratitudes');
            exit;
        }
    }
}

$gratitudes = [];
if ($pdo) {
    $gratitudesStmt = $pdo->query(
        'SELECT g.id, g.gratitude_date, g.info_text, g.photo_path, g.created_at,
                u.first_name, u.last_name
         FROM gratitudes g
         INNER JOIN users u ON u.id = g.user_id
         ORDER BY g.gratitude_date DESC, g.created_at DESC'
    );
    $gratitudes = $gratitudesStmt->fetchAll();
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
  <title>Волонтерство | Лапа Надежды</title>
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
          <li><a class="text-orange-800" href="volunteer.php">Волонтерство</a></li>
          <li><a class="transition hover:text-orange-700" href="news.php">Новости и статьи</a></li>
          <li><a class="transition hover:text-orange-700" href="about.php">О нас</a></li>
          <li><a class="transition hover:text-orange-700" href="contacts.php">Контакты</a></li>
          <li><a class="transition hover:text-orange-700" href="faq.php">FAQ</a></li>
        </ul>
      </nav>
      <div class="hidden items-center gap-3 lg:flex">
        <?php if ($isAuthorized): ?>
          <a href="profile.php" class="text-sm font-medium text-stone-700 transition hover:text-orange-700">Профиль</a>
          <a href="volunteer.php?action=logout" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100">Выход</a>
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
        <li><a class="block py-2 text-orange-800" href="volunteer.php">Волонтерство</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="news.php">Новости и статьи</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="about.php">О нас</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="contacts.php">Контакты</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="faq.php">FAQ</a></li>
        <?php if ($isAuthorized): ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="profile.php">Профиль</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="volunteer.php?action=logout">Выход</a></li>
        <?php else: ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="login.php">Вход</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="register.php">Регистрация</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main class="mx-auto max-w-6xl px-6 pb-16 pt-32">
    <?php if ($dbError !== ''): ?>
      <p class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($dbError); ?></p>
    <?php endif; ?>
    <?php if ($flash['text'] !== ''): ?>
      <p class="mb-6 rounded-xl px-4 py-3 <?php echo $flash['type'] === 'error' ? 'border border-red-200 bg-red-50 text-red-700' : 'border border-emerald-200 bg-emerald-50 text-emerald-700'; ?>"><?php echo h($flash['text']); ?></p>
    <?php endif; ?>

    <section class="relative overflow-hidden rounded-3xl border border-amber-200 bg-white shadow-sm">
      <img src="img/volunteer-hero.jpg" alt="Волонтеры с животными" class="h-80 w-full object-cover" onerror="this.onerror=null;this.src='https://images.pexels.com/photos/7210269/pexels-photo-7210269.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=900&w=1600';" />
      <div class="absolute inset-0 bg-gradient-to-r from-amber-50/92 via-amber-50/70 to-transparent"></div>
      <div class="absolute inset-0 flex items-end p-8 md:p-10">
        <div class="max-w-3xl">
          <h1 class="text-4xl font-bold text-orange-900 md:text-5xl">Волонтерство</h1>
          <p class="mt-3 text-stone-700">Мы приглашаем волонтеров в команду помощи животным. Вы можете участвовать в уходе, перевозках, контенте, организации мероприятий и сопровождении заявок.</p>
          <a href="volunteer-request.php" class="mt-6 inline-flex rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800">Стать волонтером</a>
        </div>
      </div>
    </section>

    <section class="mt-10">
      <h2 class="text-3xl font-bold text-orange-900">Роли волонтеров</h2>
      <div class="mt-5 grid gap-4 text-stone-700 md:grid-cols-2">
        <p><span class="font-semibold text-stone-900">Куратор животных:</span> сопровождает подопечного от спасения до пристройства, держит связь с передержкой и будущими хозяевами.</p>
        <p><span class="font-semibold text-stone-900">Передержка:</span> временно принимает животное у себя дома, помогает адаптироваться и восстановиться.</p>
        <p><span class="font-semibold text-stone-900">Транспортировка:</span> помогает перевозить животных в клиники, на передержки и встречи с семьями.</p>
        <p><span class="font-semibold text-stone-900">Контент и соцсети:</span> готовит публикации, карточки питомцев, фото и видео для поиска хозяев.</p>
        <p><span class="font-semibold text-stone-900">Организация мероприятий:</span> участвует в проведении акций, фестивалей и просветительских встреч.</p>
        <p><span class="font-semibold text-stone-900">Сбор помощи:</span> координирует пункты приема и распределение кормов, лекарств и инвентаря.</p>
        <p><span class="font-semibold text-stone-900">Фотограф:</span> делает качественные фото животных (и мероприятий), чтобы привлечь внимание к их судьбе, помогает с визуальным оформлением постов и объявлений о пристройстве.</p>
        <p><span class="font-semibold text-stone-900">Координатор заявок:</span> принимает и обрабатывает обращения, связывает волонтёров, передаёт информацию в работу и контролирует решение каждого случая.</p>
      </div>
      <a href="volunteer-request.php" class="mt-6 inline-flex rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800">Стать волонтером</a>
    </section>

    <section class="mt-10" id="gratitudes">
      <h2 class="text-3xl font-bold text-orange-900">Благодарности</h2>
      <p class="mt-3 text-stone-700">Спасибо каждому, кто помогает хвостикам обрести дом и заботу.</p>

      <?php if (count($gratitudes) > 0): ?>
        <div class="mt-5">
          <div class="relative">
            <div class="overflow-hidden rounded-2xl">
              <div id="gratitude-track" class="flex transition-transform duration-500 ease-out">
                <?php foreach ($gratitudes as $gratitude): ?>
                  <article class="w-1/3 shrink-0 px-2">
                    <div class="flex h-full flex-col overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
                      <img src="<?php echo h($gratitude['photo_path'] ?: 'img/gratitudes/default.jpg'); ?>" alt="Благодарность" class="h-56 w-full object-cover" onerror="this.onerror=null;this.src='https://images.pexels.com/photos/6647037/pexels-photo-6647037.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=700&w=1100';" />
                      <div class="flex flex-1 flex-col p-4">
                        <p class="text-sm text-stone-500"><?php echo h(date('d.m.Y', strtotime($gratitude['gratitude_date']))); ?> · <?php echo h(trim($gratitude['first_name'] . ' ' . $gratitude['last_name'])); ?></p>
                        <p class="mt-2 flex-1 overflow-hidden text-sm text-stone-700" style="display:-webkit-box;-webkit-line-clamp:4;-webkit-box-orient:vertical;"><?php echo h($gratitude['info_text']); ?></p>
                        <?php if ($canModerateGratitudes): ?>
                          <form method="POST" class="mt-3">
                            <input type="hidden" name="form_type" value="delete_gratitude" />
                            <input type="hidden" name="gratitude_id" value="<?php echo (int) $gratitude['id']; ?>" />
                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50">Удалить благодарность</button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            </div>
            <button id="gratitude-prev" type="button" class="absolute -left-11 top-1/2 -translate-y-1/2 rounded-full bg-white px-3 py-2 text-sm font-semibold text-stone-800 shadow ring-1 ring-amber-200">←</button>
            <button id="gratitude-next" type="button" class="absolute -right-11 top-1/2 -translate-y-1/2 rounded-full bg-white px-3 py-2 text-sm font-semibold text-stone-800 shadow ring-1 ring-amber-200">→</button>
          </div>
        </div>
      <?php else: ?>
        <p class="mt-5 text-stone-600">Пока благодарностей нет. Вы можете оставить первую.</p>
      <?php endif; ?>

      <?php if ($isAuthorized): ?>
        <form method="POST" enctype="multipart/form-data" class="mt-8 rounded-2xl border border-amber-200 bg-white p-6 shadow-sm">
          <input type="hidden" name="form_type" value="add_gratitude" />
          <h3 class="text-2xl font-bold text-orange-900">Оставить благодарность</h3>
          <label class="mt-4 grid gap-2">
            <span class="font-medium">Текст благодарности</span>
            <textarea name="info_text" rows="4" required minlength="10" maxlength="2000" class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500" placeholder="Напишите ваше сообщение"></textarea>
          </label>
          <label class="mt-4 grid gap-2">
            <span class="font-medium">Фото (необязательно)</span>
            <input name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="rounded-lg border border-amber-300 bg-white px-4 py-3 file:mr-3 file:rounded-md file:border-0 file:bg-amber-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-orange-800" />
          </label>
          <button type="submit" class="mt-5 rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800">Опубликовать благодарность</button>
        </form>
      <?php else: ?>
        <p class="mt-8 rounded-xl border border-amber-200 bg-white px-4 py-3 text-stone-700">Чтобы оставить благодарность, войдите в аккаунт: <a href="login.php" class="font-semibold text-orange-800 hover:text-orange-900">Вход</a></p>
      <?php endif; ?>
    </section>
  </main>

  <script>
    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    menuButton.addEventListener('click', () => {
      mobileMenu.classList.toggle('hidden');
    });

    const gratitudeTrack = document.getElementById('gratitude-track');
    const gratitudePrev = document.getElementById('gratitude-prev');
    const gratitudeNext = document.getElementById('gratitude-next');
    if (gratitudeTrack && gratitudePrev && gratitudeNext) {
      const slides = Array.from(gratitudeTrack.children);
      let index = 0;

      function getVisibleCount() {
        return 3;
      }

      function getMaxIndex() {
        return Math.max(0, slides.length - getVisibleCount());
      }

      function updateSlider() {
        const maxIndex = getMaxIndex();
        if (index > maxIndex) {
          index = maxIndex;
        }
        if (index < 0) {
          index = 0;
        }
        gratitudeTrack.style.transform = `translateX(-${index * (100 / getVisibleCount())}%)`;
      }

      gratitudePrev.addEventListener('click', () => {
        index = index > 0 ? index - 1 : getMaxIndex();
        updateSlider();
      });

      gratitudeNext.addEventListener('click', () => {
        index = index < getMaxIndex() ? index + 1 : 0;
        updateSlider();
      });

      updateSlider();
    }
  </script>
</body>
</html>