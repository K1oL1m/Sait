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
$isAdmin = false;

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
    $isAdmin = $roleStmt->fetchColumn() === 'admin';
}

if (!$isAdmin) {
    header('Location: profile.php');
    exit;
}

$allowedStatuses = ['new', 'in_review', 'accepted', 'rejected'];

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update status
    if (isset($_POST['id'], $_POST['status'])) {
        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'new');

        if ($id > 0 && in_array($status, $allowedStatuses, true)) {
            $stmt = $pdo->prepare('UPDATE volunteer_applications SET status = :status WHERE id = :id');
            $stmt->execute(['status' => $status, 'id' => $id]);
        }
        header('Location: volunteer-applications.php');
        exit;
    }

    // Delete record
    if (isset($_POST['delete_id'])) {
        $deleteId = (int) ($_POST['delete_id'] ?? 0);

        if ($deleteId > 0) {
            $stmt = $pdo->prepare('DELETE FROM volunteer_applications WHERE id = :id');
            $stmt->execute(['id' => $deleteId]);
        }
        header('Location: volunteer-applications.php');
        exit;
    }

    header('Location: volunteer-applications.php');
    exit;
}

$applications = [];
$filterStatus = (string) ($_GET['status'] ?? '');

if ($filterStatus !== '' && !in_array($filterStatus, $allowedStatuses, true)) {
    $filterStatus = '';
}

if ($pdo) {
    $params = [];
    $whereSql = '';

    if ($filterStatus !== '') {
        $whereSql = 'WHERE v.status = :status';
        $params['status'] = $filterStatus;
    }

    $stmt = $pdo->prepare(
        'SELECT v.id, v.phone, v.motivation_text, v.best_qualities, v.hours_per_week, v.status, v.created_at,
                u.first_name, u.last_name, u.middle_name, u.email, u.age, u.about, u.photo_path,
                vr.role_title
         FROM volunteer_applications v
         INNER JOIN users u ON u.id = v.user_id
         INNER JOIN volunteer_roles vr ON vr.id = v.target_volunteer_role_id
         ' . $whereSql . '
         ORDER BY v.created_at DESC'
    );
    $stmt->execute($params);
    $applications = $stmt->fetchAll();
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
  <title>Заявки На Волонтерство | Лапа Надежды</title>
  <link rel="icon" type="image/png" href="img/favicon.png" />
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-amber-50 text-stone-800">
  <main class="mx-auto max-w-6xl px-6 py-10">
    <a href="profile.php" class="text-sm font-semibold text-orange-800 hover:text-orange-900">← В профиль</a>
    <h1 class="mt-3 text-3xl font-bold text-orange-900">Заявки на волонтерство</h1>

    <?php if ($error !== ''): ?>
      <p class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($error); ?></p>
    <?php endif; ?>

    <section class="mt-6 rounded-2xl border border-amber-200 bg-white p-4 shadow-sm">
      <form method="GET" class="flex flex-wrap items-end gap-3">
        <div class="min-w-[240px]">
          <label class="block text-sm font-semibold text-stone-800" for="status">Фильтр по статусу</label>
          <select id="status" name="status" class="mt-1 w-full rounded-lg border border-amber-300 px-3 py-2 text-sm">
            <option value="" <?php echo $filterStatus === '' ? 'selected' : ''; ?>>Все</option>
            <option value="new" <?php echo $filterStatus === 'new' ? 'selected' : ''; ?>>Новая</option>
            <option value="in_review" <?php echo $filterStatus === 'in_review' ? 'selected' : ''; ?>>На рассмотрении</option>
            <option value="accepted" <?php echo $filterStatus === 'accepted' ? 'selected' : ''; ?>>Принята</option>
            <option value="rejected" <?php echo $filterStatus === 'rejected' ? 'selected' : ''; ?>>Отклонена</option>
          </select>
        </div>

        <button type="submit" class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-800">
          Применить
        </button>

        <a href="volunteer-applications.php" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-semibold text-orange-800 hover:bg-amber-50">
          Сбросить
        </a>
      </form>
    </section>

    <section class="mt-6 space-y-4">
      <?php foreach ($applications as $item): ?>
        <article class="rounded-2xl border border-amber-200 bg-white p-4 shadow-sm">
          <div class="flex flex-wrap gap-4">
            <div class="min-w-[260px] flex-1">
              <p class="font-semibold text-stone-900">
                Заявка #<?php echo (int) $item['id']; ?> · <?php echo h(trim($item['first_name'] . ' ' . $item['last_name'] . ' ' . ($item['middle_name'] ?? ''))); ?>
              </p>
              <p class="text-sm text-stone-500">
                <?php echo h(date('d.m.Y H:i', strtotime($item['created_at']))); ?> · Роль: <?php echo h($item['role_title']); ?>
              </p>

              <div class="mt-2 flex items-center gap-2">
                <img
                  src="<?php echo h($item['photo_path'] ?: 'img/users/default.jpg'); ?>"
                  alt="Фото заявителя"
                  class="h-10 w-10 rounded-full object-cover ring-1 ring-amber-200"
                  onerror="this.onerror=null;this.src='img/users/default.jpg';"
                />
                <div class="text-sm text-stone-700">
                  <p>Email: <?php echo h($item['email']); ?></p>
                  <p>Возраст: <?php echo $item['age'] !== null ? (int) $item['age'] : 'Не указан'; ?></p>
                </div>
              </div>

              <p class="mt-2 text-sm text-stone-700">Телефон: <?php echo h($item['phone']); ?></p>
              <p class="mt-2 text-sm text-stone-700"><span class="font-semibold">Почему хочет стать волонтером:</span> <?php echo h($item['motivation_text']); ?></p>
              <p class="mt-2 text-sm text-stone-700"><span class="font-semibold">Лучшие качества:</span> <?php echo h($item['best_qualities']); ?></p>
              <p class="mt-2 text-sm text-stone-700"><span class="font-semibold">Часов в неделю:</span> <?php echo (int) $item['hours_per_week']; ?></p>

              <?php if (!empty($item['about'])): ?>
                <p class="mt-2 text-sm text-stone-700"><span class="font-semibold">О себе:</span> <?php echo h($item['about']); ?></p>
              <?php endif; ?>
            </div>

            <div class="grid gap-2 self-start">
              <form method="POST" class="grid gap-2">
                <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>" />
                <select name="status" class="rounded-lg border border-amber-300 px-3 py-2 text-sm">
                  <option value="new" <?php echo $item['status'] === 'new' ? 'selected' : ''; ?>>Новая</option>
                  <option value="in_review" <?php echo $item['status'] === 'in_review' ? 'selected' : ''; ?>>На рассмотрении</option>
                  <option value="accepted" <?php echo $item['status'] === 'accepted' ? 'selected' : ''; ?>>Принята</option>
                  <option value="rejected" <?php echo $item['status'] === 'rejected' ? 'selected' : ''; ?>>Отклонена</option>
                </select>
                <button type="submit" class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-800">
                  Сохранить статус
                </button>
              </form>

              <form method="POST" onsubmit="return confirm('Точно удалить заявку #<?php echo (int) $item['id']; ?>?');" class="grid gap-2">
                <input type="hidden" name="delete_id" value="<?php echo (int) $item['id']; ?>" />
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                  Удалить
                </button>
              </form>
            </div>
          </div>
        </article>
      <?php endforeach; ?>

      <?php if (count($applications) === 0): ?>
        <p class="rounded-xl border border-amber-200 bg-white p-4 text-stone-700">
          Заявки не найдены по выбранным условиям.
        </p>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
