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
    $error = 'Не удалось подключиться к базе данных.';
}

// Проверяем права администратора
$userId = (int) $_SESSION['user_id'];
$isAdmin = false;

if ($pdo) {
    $stmt = $pdo->prepare('SELECT r.role_name FROM users u INNER JOIN roles r ON u.role_id = r.id WHERE u.id = :id');
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch();
    
    if ($user && $user['role_name'] === 'admin') {
        $isAdmin = true;
    }
}

if (!$isAdmin) {
    header('Location: profile.php');
    exit;
}

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $targetUserId = (int) ($_POST['user_id'] ?? 0);
        
        // Защита от самоудаления/самоизменения
        if ($targetUserId === $userId) {
            $error = 'Вы не можете изменить/удалить свою собственную учетную запись.';
        } else {
            try {
                if ($_POST['action'] === 'change_role' && isset($_POST['new_role_id'])) {
                    $newRoleId = (int) $_POST['new_role_id'];
                    $stmt = $pdo->prepare('UPDATE users SET role_id = :role_id WHERE id = :id');
                    $stmt->execute(['role_id' => $newRoleId, 'id' => $targetUserId]);
                    $success = 'Роль пользователя изменена.';
                } 
                elseif ($_POST['action'] === 'delete_user') {
                    // Сначала удаляем фото пользователя
                    $stmt = $pdo->prepare('SELECT photo_path FROM users WHERE id = :id');
                    $stmt->execute(['id' => $targetUserId]);
                    $userData = $stmt->fetch();
                    
                    if ($userData && $userData['photo_path'] && file_exists($userData['photo_path'])) {
                        unlink($userData['photo_path']);
                    }
                    
                    $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
                    $stmt->execute(['id' => $targetUserId]);
                    $success = 'Пользователь удален.';
                }
            } catch (PDOException $e) {
                $error = 'Ошибка при выполнении операции: ' . $e->getMessage();
            }
        }
    }
}

// Фильтрация
$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? '';
$statusFilter = $_GET['status'] ?? '';

// Получаем список ролей для фильтров
$roles = [];
if ($pdo) {
    $stmt = $pdo->query('SELECT id, role_name FROM roles ORDER BY role_name');
    $roles = $stmt->fetchAll();
}

// Формируем запрос
$sql = 'SELECT u.id, u.login, u.email, u.first_name, u.last_name, u.age, u.about, u.photo_path, u.created_at, r.role_name, r.id as role_id 
        FROM users u 
        INNER JOIN roles r ON u.role_id = r.id 
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (u.login LIKE :search OR u.email LIKE :search OR u.first_name LIKE :search OR u.last_name LIKE :search)';
    $params['search'] = '%' . $search . '%';
}

if ($roleFilter !== '' && is_numeric($roleFilter)) {
    $sql .= ' AND r.id = :role_id';
    $params['role_id'] = (int) $roleFilter;
}

$sql .= ' ORDER BY u.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Управление пользователями | Лапа Надежды</title>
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
      <a href="index.php?action=logout" class="hidden rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100 lg:inline-flex">Выход</a>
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
        <li class="col-span-2"><a class="block py-2 font-semibold text-orange-700" href="index.php?action=logout">Выход</a></li>
      </ul>
    </nav>
  </header>

  <main class="mx-auto max-w-6xl px-6 pb-14 pt-28">
    <section class="rounded-2xl border border-amber-200 bg-white p-6 shadow-sm md:p-8">
      <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-bold text-orange-900">Управление пользователями</h1>
        <a href="profile.php" class="rounded-lg border border-amber-300 bg-white px-4 py-2 text-sm font-semibold text-orange-800 transition hover:bg-amber-100">← Назад к профилю</a>
      </div>

      <?php if ($error !== ''): ?>
        <p class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo h($error); ?></p>
      <?php endif; ?>
      <?php if ($success !== ''): ?>
        <p class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-700"><?php echo h($success); ?></p>
      <?php endif; ?>

      <!-- Форма фильтров -->
      <form method="GET" class="mb-6 grid gap-4 rounded-xl border border-amber-200 bg-amber-50 p-4 md:grid-cols-4">
        <div class="md:col-span-2">
          <label for="search" class="mb-1 block text-sm font-medium text-stone-700">Поиск</label>
          <input type="text" 
                 name="search" 
                 id="search" 
                 value="<?php echo h($search); ?>" 
                 placeholder="Логин, email, имя, фамилия..." 
                 class="w-full rounded-lg border border-amber-300 px-4 py-2 outline-none focus:border-orange-500" />
        </div>
        
        <div>
          <label for="role" class="mb-1 block text-sm font-medium text-stone-700">Роль</label>
          <select name="role" id="role" class="w-full rounded-lg border border-amber-300 px-4 py-2 outline-none focus:border-orange-500">
            <option value="">Все роли</option>
            <?php foreach ($roles as $role): ?>
              <option value="<?php echo h($role['id']); ?>" <?php echo $roleFilter == $role['id'] ? 'selected' : ''; ?>>
                <?php echo h($role['role_name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="flex items-end gap-2">
          <button type="submit" class="flex-1 rounded-lg bg-orange-700 px-4 py-2 font-semibold text-white transition hover:bg-orange-800">Фильтровать</button>
          <a href="users.php" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-semibold text-orange-800 transition hover:bg-amber-100">Сброс</a>
        </div>
      </form>

      <!-- Таблица пользователей -->
      <div class="overflow-hidden rounded-xl border border-amber-200">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-amber-200">
            <thead class="bg-amber-100">
              <tr>
                <th class="px-4 py-3 text-left text-sm font-semibold text-stone-700">ID</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-stone-700">Логин</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-stone-700">Email</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-stone-700">Имя</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-stone-700">Фамилия</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-stone-700">Возраст</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-stone-700">Роль</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-stone-700">Действия</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-amber-200 bg-white">
              <?php if (empty($users)): ?>
                <tr>
                  <td colspan="8" class="px-4 py-8 text-center text-stone-500">Пользователи не найдены</td>
                </tr>
              <?php else: ?>
                <?php foreach ($users as $user): ?>
                  <tr class="hover:bg-amber-50/50">
                    <td class="px-4 py-3 text-sm font-medium text-stone-700"><?php echo h($user['id']); ?></td>
                    <td class="px-4 py-3 text-sm text-stone-700"><?php echo h($user['login']); ?></td>
                    <td class="px-4 py-3 text-sm text-stone-700"><?php echo h($user['email']); ?></td>
                    <td class="px-4 py-3 text-sm text-stone-700"><?php echo h($user['first_name']); ?></td>
                    <td class="px-4 py-3 text-sm text-stone-700"><?php echo h($user['last_name']); ?></td>
                    <td class="px-4 py-3 text-sm text-stone-700"><?php echo h($user['age'] ?? '-'); ?></td>
                    <td class="px-4 py-3 text-sm">
                      <form method="POST" class="inline" onsubmit="return confirm('Изменить роль пользователя?');">
                        <input type="hidden" name="action" value="change_role" />
                        <input type="hidden" name="user_id" value="<?php echo h($user['id']); ?>" />
                        <select name="new_role_id" class="rounded border border-amber-300 px-2 py-1 text-sm focus:border-orange-500 focus:outline-none">
                          <?php foreach ($roles as $role): ?>
                            <option value="<?php echo h($role['id']); ?>" <?php echo $user['role_id'] == $role['id'] ? 'selected' : ''; ?>>
                              <?php echo h($role['role_name']); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="ml-2 rounded bg-orange-600 px-3 py-1 text-xs text-white hover:bg-orange-700 transition">Изменить</button>
                      </form>
                    </td>
                    <td class="px-4 py-3 text-sm">
                      <form method="POST" class="inline" onsubmit="return confirm('Вы уверены, что хотите удалить пользователя <?php echo h($user['login']); ?>? Это действие нельзя отменить.');">
                        <input type="hidden" name="action" value="delete_user" />
                        <input type="hidden" name="user_id" value="<?php echo h($user['id']); ?>" />
                        <button type="submit" class="rounded bg-red-600 px-3 py-1 text-xs text-white hover:bg-red-700 transition">Удалить</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php if (count($users) > 0): ?>
        <div class="mt-4 text-sm text-stone-600">
          Показано: <?php echo count($users); ?> пользователей
        </div>
      <?php endif; ?>
    </section>
  </main>

  <script>
    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    if (menuButton && mobileMenu) {
      menuButton.addEventListener('click', () => {
        mobileMenu.classList.toggle('hidden');
      });
    }
  </script>
</body>
</html>