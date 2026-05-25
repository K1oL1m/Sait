<?php
session_start();
$dbHost = 'localhost';
$dbName = 'u204218_animal_volunteer_db';
$dbUser = 'u204218_root';
$dbPass = '1';
$pdo = null;
$dbError = null;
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
    header('Location: animals.php');
    exit;
}
$isAuthorized = !empty($_SESSION['user_id']);
$canManageAnimals = false;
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
    $canManageAnimals = in_array($roleName, ['admin', 'volunteer'], true);
}
$typeFilter = trim($_GET['type'] ?? '');
$sizeFilter = trim($_GET['size'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$qFilter = trim($_GET['q'] ?? '');
$animalTypes = [];
$animals = [];
if ($pdo) {
    $typesStmt = $pdo->query('SELECT id, type_name FROM animal_types ORDER BY type_name');
    $animalTypes = $typesStmt->fetchAll();

    // ИЗМЕНЕНИЕ: Добавлены два подзапроса для проверки заявок
    // 1. Количество новых заявок (status = 'new')
    // 2. Количество одобренных заявок (status = 'approved')
    $sql = 'SELECT a.id, a.photo_path, a.name, a.age, a.rescue_info, a.pet_info, a.condition_status, a.size, t.type_name,
            (SELECT COUNT(*) FROM adoption_applications aa WHERE aa.animal_id = a.id AND aa.status = "new") AS pending_applications_count,
            (SELECT COUNT(*) FROM adoption_applications aa WHERE aa.animal_id = a.id AND aa.status = "approved") AS approved_applications_count
            FROM animals a
            INNER JOIN animal_types t ON t.id = a.animal_type_id
            WHERE 1=1';
    $params = [];
    if ($typeFilter !== '') {
        $sql .= ' AND a.animal_type_id = :type_id';
        $params['type_id'] = (int) $typeFilter;
    }
    if ($sizeFilter !== '') {
        $sql .= ' AND a.size = :size';
        $params['size'] = $sizeFilter;
    }
    if ($statusFilter !== '') {
        $sql .= ' AND a.condition_status = :status';
        $params['status'] = $statusFilter;
    }
    if ($qFilter !== '') {
        $sql .= ' AND (a.name LIKE :q OR a.rescue_info LIKE :q OR a.pet_info LIKE :q OR t.type_name LIKE :q)';
        $params['q'] = '%' . $qFilter . '%';
    }
    $sql .= ' ORDER BY a.created_at DESC';
    $animalsStmt = $pdo->prepare($sql);
    $animalsStmt->execute($params);
    $animals = $animalsStmt->fetchAll();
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
<title>Животные | Лапа Надежды</title>
<link rel="icon" type="image/png" href="img/favicon.png" />
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-amber-50 text-stone-800">
<header class="fixed inset-x-0 top-0 z-30 border-b border-amber-200 bg-amber-50/95 backdrop-blur-sm">
<div class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-6 py-4">
<a href="index.php" class="text-2xl font-bold tracking-tight text-orange-800">Лапа Надежды</a>
<nav aria-label="Главное меню" class="hidden lg:block">
<ul class="flex items-center gap-6 text-sm font-medium text-stone-700">
<li><a class="text-orange-800" href="animals.php">Животные</a></li>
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
<a href="animals.php?action=logout" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100">Выход</a>
<?php else: ?>
<a href="login.php" class="text-sm font-medium text-stone-700 transition hover:text-orange-700">Вход</a>
<a href="register.php" class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-orange-800">Регистрация</a>
<?php endif; ?>
</div>
<button id="mobile-menu-button" class="rounded-md border border-amber-300 px-3 py-2 text-sm font-medium text-orange-800 lg:hidden">Меню</button>
</div>
<nav id="mobile-menu" class="hidden border-t border-amber-200 bg-amber-50 lg:hidden" aria-label="Мобильное меню">
<ul class="mx-auto grid max-w-6xl grid-cols-2 gap-2 px-6 py-3 text-sm font-medium text-stone-700">
<li><a class="block py-2 text-orange-800" href="animals.php">Животные</a></li>
<li><a class="block py-2 hover:text-orange-700" href="help.php">Как помочь</a></li>
<li><a class="block py-2 hover:text-orange-700" href="volunteer.php">Волонтерство</a></li>
<li><a class="block py-2 hover:text-orange-700" href="news.php">Новости и статьи</a></li>
<li><a class="block py-2 hover:text-orange-700" href="about.php">О нас</a></li>
<li><a class="block py-2 hover:text-orange-700" href="contacts.php">Контакты</a></li>
<li><a class="block py-2 hover:text-orange-700" href="faq.php">FAQ</a></li>
<?php if ($isAuthorized): ?>
<li><a class="block py-2 font-semibold text-orange-700" href="profile.php">Профиль</a></li>
<li><a class="block py-2 font-semibold text-orange-700" href="animals.php?action=logout">Выход</a></li>
<?php else: ?>
<li><a class="block py-2 font-semibold text-orange-700" href="login.php">Вход</a></li>
<li><a class="block py-2 font-semibold text-orange-700" href="register.php">Регистрация</a></li>
<?php endif; ?>
</ul>
</nav>
</header>
<main class="mx-auto max-w-6xl px-6 pb-16 pt-28">
<section class="relative overflow-hidden rounded-3xl border border-amber-200 bg-white/90 p-7 shadow-sm">
<img src="img/animals/animals-bg.jpg" alt="Фон животных" class="absolute inset-0 h-full w-full object-cover opacity-20" onerror="this.onerror=null;this.style.display='none';" />
<div class="relative">
<h1 class="text-4xl font-bold text-orange-900">Наши питомцы</h1>
<p class="mt-3 max-w-2xl text-stone-700">Выберите любимца и отправьте заявку на взятие питомца. Каждому хвостику нужен дом и забота.</p>
<?php if ($canManageAnimals): ?>
<a href="animal-manage.php" class="mt-5 inline-flex rounded-lg border border-amber-300 bg-white px-5 py-2.5 text-sm font-semibold text-orange-800 transition hover:bg-amber-100">Управление питомцами</a>
<?php endif; ?>
</div>
</section>
<?php if ($dbError): ?>
<section class="mt-8">
<p class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($dbError); ?></p>
</section>
<?php endif; ?>
<section class="mt-8 rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
<form method="GET" class="grid gap-4 md:grid-cols-4">
<label class="grid gap-2">
<span class="text-sm font-medium">Вид</span>
<select name="type" class="rounded-lg border border-amber-300 bg-white px-3 py-2 outline-none focus:border-orange-500">
<option value="">Все</option>
<?php foreach ($animalTypes as $type): ?>
<option value="<?php echo (int) $type['id']; ?>" <?php echo $typeFilter === (string) $type['id'] ? 'selected' : ''; ?>>
<?php echo h($type['type_name']); ?>
</option>
<?php endforeach; ?>
</select>
</label>
<label class="grid gap-2">
<span class="text-sm font-medium">Размер</span>
<select name="size" class="rounded-lg border border-amber-300 bg-white px-3 py-2 outline-none focus:border-orange-500">
<option value="">Любой</option>
<option value="small" <?php echo $sizeFilter === 'small' ? 'selected' : ''; ?>>Маленький</option>
<option value="medium" <?php echo $sizeFilter === 'medium' ? 'selected' : ''; ?>>Средний</option>
<option value="large" <?php echo $sizeFilter === 'large' ? 'selected' : ''; ?>>Большой</option>
</select>
</label>
<label class="grid gap-2">
<span class="text-sm font-medium">Состояние</span>
<input name="status" type="text" value="<?php echo h($statusFilter); ?>" placeholder="Например, Готов к пристройству" class="rounded-lg border border-amber-300 px-3 py-2 outline-none focus:border-orange-500" />
</label>
<label class="grid gap-2">
<span class="text-sm font-medium">Поиск</span>
<input name="q" type="text" value="<?php echo h($qFilter); ?>" placeholder="Имя, вид, история" class="rounded-lg border border-amber-300 px-3 py-2 outline-none focus:border-orange-500" />
</label>
<div class="md:col-span-4 flex flex-wrap gap-3">
<button type="submit" class="rounded-lg bg-orange-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-800">Применить фильтры</button>
<a href="animals.php" class="rounded-lg border border-amber-300 px-5 py-2.5 text-sm font-semibold text-orange-800 transition hover:bg-amber-100">Сбросить</a>
</div>
</form>
</section>
<section class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
<?php if (!$pdo || count($animals) === 0): ?>
<p class="text-stone-600">По выбранным фильтрам питомцы не найдены.</p>
<?php else: ?>
<?php foreach ($animals as $animal): ?>
<!-- ИЗМЕНЕНИЕ: Добавлен conditional rendering для одобренных заявок -->
<?php 
$hasApprovedApplication = (int)$animal['approved_applications_count'] > 0;
$hasPendingApplication = (int)$animal['pending_applications_count'] > 0;
?>
<!-- ИЗМЕНЕНИЕ: Для одобренных заявок добавляем opacity и отображение особого бейджа -->
<article class="group relative overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm <?php echo $hasApprovedApplication ? 'opacity-60' : ''; ?>">
<?php if ($hasApprovedApplication): ?>
<!-- ИЗМЕНЕНИЕ: Красный бейдж для одобренной заявки -->
<div class="absolute top-3 right-3 z-10 rounded-full bg-red-600 px-3 py-1.5 text-xs font-bold text-white shadow-lg">
    Заявка одобрена
</div>
<?php elseif ($hasPendingApplication): ?>
<!-- ИЗМЕНЕНИЕ: Жёлтый бейдж для заявки на рассмотрении -->
<div class="absolute top-3 right-3 z-10 rounded-full bg-yellow-500 px-3 py-1.5 text-xs font-bold text-white shadow-lg">
    Заявка подана
</div>
<?php endif; ?>
<div class="overflow-hidden">
<button type="button" class="js-open-photo block w-full <?php echo $hasApprovedApplication ? 'cursor-default' : 'cursor-zoom-in'; ?>" data-full="<?php echo h($animal['photo_path'] ?: 'img/animals/default.jpg'); ?>" data-alt="<?php echo h($animal['name']); ?>" <?php echo $hasApprovedApplication ? 'disabled' : ''; ?>>
<img src="<?php echo h($animal['photo_path'] ?: 'img/animals/default.jpg'); ?>" alt="<?php echo h($animal['name']); ?>" class="h-56 w-full object-cover transition duration-500 <?php echo $hasApprovedApplication ? '' : 'group-hover:scale-105'; ?>" onerror="this.onerror=null;this.src='img/animals/default.jpg';" />
</button>
</div>
<div class="p-5">
<h2 class="text-2xl font-bold text-orange-900"><?php echo h($animal['name']); ?></h2>
<p class="mt-1 text-sm text-stone-500">Вид: <?php echo h($animal['type_name']); ?></p>
<p class="mt-1 text-sm text-stone-500">Возраст: <?php echo $animal['age'] !== null ? (int) $animal['age'] . ' лет' : 'Не указан'; ?></p>
<p class="mt-1 text-sm text-stone-500">Размер: <?php echo h(size_ru($animal['size'])); ?></p>
<p class="mt-1 text-sm text-stone-500">Состояние: <?php echo h($animal['condition_status']); ?></p>

<!-- ИЗМЕНЕНИЕ: Условное отображение статуса заявки -->
<?php if ($hasApprovedApplication): ?>
<!-- ИЗМЕНЕНИЕ: Сообщение об одобренной заявке -->
<p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700">
    ✓ Заявка одобрена! Питомец скоро покинет приют.
</p>
<p class="mt-1 text-xs text-stone-500">Карточка будет удалена в ближайшее время</p>
<?php elseif ($hasPendingApplication): ?>
<!-- ИЗМЕНЕНИЕ: Сообщение о заявке на рассмотрении -->
<p class="mt-1 text-sm font-semibold text-yellow-600">⏳ На рассмотрении: <?php echo (int)$animal['pending_applications_count']; ?> заявка(-ок)</p>
<?php endif; ?>

<p class="mt-3 text-stone-700 <?php echo $hasApprovedApplication ? 'line-through' : ''; ?>"><?php echo h($animal['rescue_info']); ?></p>
<?php if (!empty($animal['pet_info'])): ?>
<p class="mt-3 text-sm leading-relaxed text-stone-600 <?php echo $hasApprovedApplication ? 'line-through' : ''; ?>"><span class="font-semibold">Информация о питомце:</span> <?php echo h($animal['pet_info']); ?></p>
<?php endif; ?>

<!-- ИЗМЕНЕНИЕ: Для одобренных заявок кнопка становится неактивной -->
<?php if ($hasApprovedApplication): ?>
<button disabled class="mt-4 w-full rounded-lg bg-stone-300 px-5 py-2.5 text-sm font-semibold text-stone-500 cursor-not-allowed">
    Питомец уже пристраивается
</button>
<?php else: ?>
<a href="adoption-request.php?animal_id=<?php echo (int) $animal['id']; ?>" class="mt-4 inline-flex rounded-lg bg-orange-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-800">
    Подать заявку на взятие питомца
</a>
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
    const photoModal = document.getElementById('photo-modal');
    const photoModalImage = document.getElementById('photo-modal-image');
    const photoModalClose = document.getElementById('photo-modal-close');
    const photoButtons = document.querySelectorAll('.js-open-photo');
    photoButtons.forEach((button) => {
      // ИЗМЕНЕНИЕ: Не открываем модальное окно для одобренных заявок
      if (!button.disabled) {
        button.addEventListener('click', () => {
          photoModalImage.src = button.dataset.full;
          photoModalImage.alt = button.dataset.alt || 'Фото питомца';
          photoModal.classList.remove('hidden');
          photoModal.classList.add('flex');
        });
      }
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
