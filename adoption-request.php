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

$animalId = (int) ($_GET['animal_id'] ?? $_POST['animal_id'] ?? 0);
$animal = null;

if ($pdo && $animalId > 0) {
    $animalStmt = $pdo->prepare(
        'SELECT a.id, a.name, a.photo_path, a.age, a.size, a.condition_status, a.rescue_info, a.pet_info, t.type_name
         FROM animals a
         INNER JOIN animal_types t ON t.id = a.animal_type_id
         WHERE a.id = :id
         LIMIT 1'
    );
    $animalStmt->execute(['id' => $animalId]);
    $animal = $animalStmt->fetch();
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $motivation = trim($_POST['motivation_text'] ?? '');

    if (!$animal) {
        $error = 'Питомец не найден. Выберите питомца из каталога.';
    } elseif (!preg_match('/^\+?[0-9\s\-()]{10,20}$/', $phone)) {
        $error = 'Введите корректный номер телефона.';
    } elseif (mb_strlen($motivation) < 20 || mb_strlen($motivation) > 2000) {
        $error = 'Текст мотивации должен быть от 20 до 2000 символов.';
    } else {
        $insertStmt = $pdo->prepare(
            'INSERT INTO adoption_applications (user_id, animal_id, phone, motivation_text, status)
             VALUES (:user_id, :animal_id, :phone, :motivation_text, :status)'
        );
        $insertStmt->execute([
            'user_id' => (int) $_SESSION['user_id'],
            'animal_id' => (int) $animal['id'],
            'phone' => $phone,
            'motivation_text' => $motivation,
            'status' => 'new',
        ]);
        $success = 'Заявка успешно отправлена. Мы свяжемся с вами в ближайшее время.';
    }
}

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function size_ru(string $size): string {
    if ($size === 'small') {
        return 'Маленький';
    }
    if ($size === 'medium') {
        return 'Средний';
    }
    if ($size === 'large') {
        return 'Большой';
    }
    return $size;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Заявка на взятие питомца | Лапа Надежды</title>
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
        <a href="profile.php" class="text-sm font-medium text-stone-700 transition hover:text-orange-700">Профиль</a>
        <a href="adoption-request.php?action=logout" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100">Выход</a>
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
        <li><a class="block py-2 font-semibold text-orange-700" href="adoption-request.php?action=logout">Выход</a></li>
      </ul>
    </nav>
  </header>

  <main class="mx-auto max-w-6xl px-6 pb-16 pt-28">
    <section>
      <h1 class="text-4xl font-bold text-orange-900">Заявка на взятие питомца</h1>
      <p class="mt-3 text-stone-700">Заполните форму, и мы свяжемся с вами после обработки заявки.</p>
    </section>

    <?php if ($error !== ''): ?>
      <p class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($error); ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
      <p class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-700"><?php echo h($success); ?></p>
    <?php endif; ?>

    <?php if ($animal): ?>
      <section class="mt-8 grid gap-8 lg:grid-cols-2">
        <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
          <button type="button" class="js-open-photo block w-full cursor-zoom-in" data-full="<?php echo h($animal['photo_path'] ?: 'img/animals/default.jpg'); ?>" data-alt="<?php echo h($animal['name']); ?>">
            <img src="<?php echo h($animal['photo_path'] ?: 'img/animals/default.jpg'); ?>" alt="<?php echo h($animal['name']); ?>" class="h-80 w-full object-cover" onerror="this.onerror=null;this.src='img/animals/default.jpg';" />
          </button>
          <div class="p-5">
            <h2 class="text-2xl font-bold text-orange-900"><?php echo h($animal['name']); ?></h2>
            <p class="mt-2 text-sm text-stone-600">Вид: <?php echo h($animal['type_name']); ?></p>
            <p class="mt-1 text-sm text-stone-600">Возраст: <?php echo $animal['age'] !== null ? (int) $animal['age'] . ' лет' : 'Не указан'; ?></p>
            <p class="mt-1 text-sm text-stone-600">Размер: <?php echo h(size_ru($animal['size'])); ?></p>
            <p class="mt-1 text-sm text-stone-600">Состояние: <?php echo h($animal['condition_status']); ?></p>
            <p class="mt-3 text-stone-700"><span class="font-semibold">Кратко:</span> <?php echo h($animal['rescue_info']); ?></p>
            <?php if (!empty($animal['pet_info'])): ?>
              <p class="mt-3 text-sm leading-relaxed text-stone-600"><span class="font-semibold">Информация о питомце:</span> <?php echo h($animal['pet_info']); ?></p>
            <?php endif; ?>
          </div>
        </article>

        <form method="POST" class="rounded-2xl border border-amber-200 bg-white p-6 shadow-sm">
          <input type="hidden" name="animal_id" value="<?php echo (int) $animal['id']; ?>" />
          <h2 class="text-2xl font-bold text-orange-900">Данные заявки</h2>
          <label class="mt-4 grid gap-2">
            <span class="font-medium">Номер телефона</span>
            <input name="phone" type="tel" required placeholder="+7 (900) 000-00-00" class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500" />
          </label>
          <label class="mt-4 grid gap-2">
            <span class="font-medium">Почему вы хотите взять этого питомца</span>
            <textarea name="motivation_text" rows="6" required minlength="20" maxlength="2000" placeholder="Расскажите о вашем опыте и условиях для питомца" class="rounded-lg border border-amber-300 px-4 py-3 outline-none focus:border-orange-500"></textarea>
          </label>
          <div class="mt-6 flex flex-wrap gap-3">
            <button type="submit" class="rounded-lg bg-orange-700 px-6 py-3 font-semibold text-white transition hover:bg-orange-800">Отправить заявку</button>
            <a href="animals.php" class="rounded-lg border border-amber-300 px-6 py-3 font-semibold text-orange-800 transition hover:bg-amber-100">К каталогу</a>
          </div>
        </form>
      </section>
    <?php else: ?>
      <section class="mt-8">
        <p class="rounded-xl border border-amber-200 bg-white px-4 py-3 text-stone-700">
          Питомец не найден. Перейдите в <a href="animals.php" class="font-semibold text-orange-800 hover:text-orange-900">каталог животных</a> и выберите питомца.
        </p>
      </section>
    <?php endif; ?>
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

    const photoModal = document.getElementById('photo-modal');
    const photoModalImage = document.getElementById('photo-modal-image');
    const photoModalClose = document.getElementById('photo-modal-close');
    const photoButtons = document.querySelectorAll('.js-open-photo');

    photoButtons.forEach((button) => {
      button.addEventListener('click', () => {
        photoModalImage.src = button.dataset.full;
        photoModalImage.alt = button.dataset.alt || 'Фото питомца';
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