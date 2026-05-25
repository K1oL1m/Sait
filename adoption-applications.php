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
$canView = false;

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
    $error = 'Не удалось подключиться к базе данных.';
}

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
    $canView = in_array($roleName, ['admin', 'volunteer'], true);
}

if (!$canView) {
    header('Location: profile.php');
    exit;
}

$allowedStatuses = ['new', 'in_review', 'approved', 'rejected'];

/**
 * Helpers
 */
function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function getPostInt(string $key): int {
    return (int) ($_POST[$key] ?? 0);
}

function getGetString(string $key): string {
    return trim((string) ($_GET[$key] ?? ''));
}

if ($pdo) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // 1) Сохранение статуса
        if (isset($_POST['id'], $_POST['status']) && !isset($_POST['delete_id'])) {
            $id = getPostInt('id');
            $status = (string) ($_POST['status'] ?? 'new');
            if ($id > 0 && in_array($status, $allowedStatuses, true)) {
                $stmt = $pdo->prepare('UPDATE adoption_applications SET status = :status WHERE id = :id');
                $stmt->execute(['status' => $status, 'id' => $id]);
            }
            header('Location: adoption-applications.php');
            exit;
        }

        // 2) Удаление
        if (isset($_POST['delete_id']) && !empty($_POST['delete_id'])) {
            $deleteId = getPostInt('delete_id');
            if ($deleteId > 0) {
                $stmt = $pdo->prepare('DELETE FROM adoption_applications WHERE id = :id');
                $stmt->execute(['id' => $deleteId]);
            }
            header('Location: adoption-applications.php');
            exit;
        }
    }
}

$applications = [];
$filters = [
    'status' => 'all',
    'q' => '',
];

if ($pdo) {
    // Фильтры из GET
    $status = getGetString('status');
    if ($status === '' || !in_array($status, $allowedStatuses, true)) {
        $status = 'all';
    }
    $q = getGetString('q');

    $filters['status'] = $status;
    $filters['q'] = $q;

    $where = [];
    $params = [];

    if ($status !== 'all') {
        $where[] = 'a.status = :status';
        $params['status'] = $status;
    }

    if ($q !== '') {
        $where[] = '(an.name LIKE :q
                      OR u.first_name LIKE :q
                      OR u.last_name LIKE :q
                      OR u.middle_name LIKE :q
                      OR u.email LIKE :q
                      OR a.phone LIKE :q)';
        $params['q'] = '%' . $q . '%';
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $stmt = $pdo->prepare(
        'SELECT a.id, a.phone, a.motivation_text, a.status, a.created_at,
                u.first_name, u.last_name, u.middle_name, u.email, u.age, u.about, u.photo_path AS user_photo,
                an.name AS animal_name, an.photo_path
         FROM adoption_applications a
         INNER JOIN users u ON u.id = a.user_id
         INNER JOIN animals an ON an.id = a.animal_id
         ' . $whereSql . '
         ORDER BY a.created_at DESC'
    );
    $stmt->execute($params);
    $applications = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Заявки На Взятие Питомцев | Лапа Надежды</title>
  <link rel="icon" type="image/png" href="img/favicon.png" />
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-amber-50 text-stone-800">
  <main class="mx-auto max-w-6xl px-6 py-10">
    <a href="profile.php" class="text-sm font-semibold text-orange-800 hover:text-orange-900">← В профиль</a>
    <h1 class="mt-3 text-3xl font-bold text-orange-900">Заявки на взятие питомцев</h1>

    <?php if ($error !== ''): ?>
      <p class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($error); ?></p>
    <?php endif; ?>

    <!-- Filters -->
    <section class="mt-6 rounded-2xl border border-amber-200 bg-white p-4 shadow-sm">
      <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex flex-col gap-2 sm:min-w-[260px]">
          <label class="text-sm font-semibold text-stone-800" for="filter-status">Статус</label>
          <select id="filter-status" name="status" class="rounded-lg border border-amber-300 px-3 py-2 text-sm">
            <option value="all" <?php echo $filters['status'] === 'all' ? 'selected' : ''; ?>>Все</option>
            <option value="new" <?php echo $filters['status'] === 'new' ? 'selected' : ''; ?>>Новая</option>
            <option value="in_review" <?php echo $filters['status'] === 'in_review' ? 'selected' : ''; ?>>На рассмотрении</option>
            <option value="approved" <?php echo $filters['status'] === 'approved' ? 'selected' : ''; ?>>Одобрена</option>
            <option value="rejected" <?php echo $filters['status'] === 'rejected' ? 'selected' : ''; ?>>Отклонена</option>
          </select>
        </div>

        <div class="flex flex-col gap-2 sm:min-w-[320px]">
          <label class="text-sm font-semibold text-stone-800" for="filter-q">Поиск</label>
          <input
            id="filter-q"
            name="q"
            value="<?php echo h($filters['q']); ?>"
            placeholder="Животное, ФИО, email или телефон"
            class="rounded-lg border border-amber-300 px-3 py-2 text-sm"
            type="text"
          />
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end">
          <button type="submit" class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-800">
            Применить
          </button>
          <a href="adoption-applications.php" class="rounded-lg border border-amber-300 bg-white px-4 py-2 text-sm font-semibold text-stone-800 hover:bg-amber-50">
            Сбросить
          </a>
        </div>
      </form>
    </section>

    <section class="mt-6 space-y-4">
      <?php foreach ($applications as $item): ?>
        <article class="rounded-2xl border border-amber-200 bg-white p-4 shadow-sm">
          <div class="flex flex-wrap gap-4">
            <img src="<?php echo h($item['photo_path'] ?: 'img/animals/default.jpg'); ?>" alt="Питомец" class="h-20 w-20 rounded-lg object-cover" onerror="this.onerror=null;this.src='img/animals/default.jpg';" />
            <div class="min-w-[230px] flex-1">
              <p class="font-semibold text-stone-900">Заявка #<?php echo (int) $item['id']; ?> · <?php echo h($item['animal_name']); ?></p>
              <p class="text-sm text-stone-500">От: <?php echo h(trim($item['first_name'] . ' ' . $item['last_name'] . ' ' . ($item['middle_name'] ?? ''))); ?> · <?php echo h(date('d.m.Y H:i', strtotime($item['created_at']))); ?></p>

              <div class="mt-2 flex flex-wrap items-center gap-2">
                <img src="<?php echo h($item['user_photo'] ?: 'img/users/default.jpg'); ?>" alt="Фото заявителя" class="h-10 w-10 rounded-full object-cover ring-1 ring-amber-200" onerror="this.onerror=null;this.src='img/users/default.jpg';" />
                <div class="text-sm text-stone-700">
                  <p>Email: <?php echo h($item['email']); ?></p>
                  <p>Возраст: <?php echo $item['age'] !== null ? (int) $item['age'] : 'Не указан'; ?></p>
                </div>
              </div>

              <p class="mt-2 text-sm text-stone-700">Телефон: <?php echo h($item['phone']); ?></p>
              <p class="mt-2 text-sm text-stone-700"><?php echo h($item['motivation_text']); ?></p>
              <?php if (!empty($item['about'])): ?>
                <p class="mt-2 text-sm text-stone-700"><span class="font-semibold">О себе:</span> <?php echo h($item['about']); ?></p>
              <?php endif; ?>
            </div>

            <div class="grid gap-2 self-start">
              <!-- Status update -->
              <form method="POST" class="grid gap-2">
                <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>" />
                <select name="status" class="rounded-lg border border-amber-300 px-3 py-2 text-sm">
                  <option value="new" <?php echo $item['status'] === 'new' ? 'selected' : ''; ?>>Новая</option>
                  <option value="in_review" <?php echo $item['status'] === 'in_review' ? 'selected' : ''; ?>>На рассмотрении</option>
                  <option value="approved" <?php echo $item['status'] === 'approved' ? 'selected' : ''; ?>>Одобрена</option>
                  <option value="rejected" <?php echo $item['status'] === 'rejected' ? 'selected' : ''; ?>>Отклонена</option>
                </select>
                <button type="submit" class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-800">
                  Сохранить статус
                </button>
              </form>

              <!-- Delete -->
              <form method="POST" onsubmit="return confirm('Удалить заявку #<?php echo (int) $item['id']; ?>? Это действие нельзя отменить.');">
                <input type="hidden" name="delete_id" value="<?php echo (int) $item['id']; ?>" />
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                  Удалить
                </button>
              </form>
            </div>
          </div>
        </article>
      <?php endforeach; ?>

      <?php if (empty($applications)): ?>
        <p class="rounded-xl border border-amber-200 bg-white px-4 py-3 text-stone-700">
          Заявки по выбранным фильтрам не найдены.
        </p>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
