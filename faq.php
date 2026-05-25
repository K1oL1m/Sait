<?php
session_start();

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: faq.php');
    exit;
}

$isAuthorized = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>FAQ | Лапа Надежды</title>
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
          <li><a class="text-orange-800" href="faq.php">FAQ</a></li>
        </ul>
      </nav>
      <div class="hidden items-center gap-3 lg:flex">
        <?php if ($isAuthorized): ?>
          <a href="profile.php" class="text-sm font-medium text-stone-700 transition hover:text-orange-700">Профиль</a>
          <a href="faq.php?action=logout" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-orange-800 transition hover:bg-amber-100">Выход</a>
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
        <li><a class="block py-2 hover:text-orange-700" href="volunteer.php">Волонтерство</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="news.php">Новости и статьи</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="about.php">О нас</a></li>
        <li><a class="block py-2 hover:text-orange-700" href="contacts.php">Контакты</a></li>
        <li><a class="block py-2 text-orange-800" href="faq.php">FAQ</a></li>
        <?php if ($isAuthorized): ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="profile.php">Профиль</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="faq.php?action=logout">Выход</a></li>
        <?php else: ?>
          <li><a class="block py-2 font-semibold text-orange-700" href="login.php">Вход</a></li>
          <li><a class="block py-2 font-semibold text-orange-700" href="register.php">Регистрация</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main class="mx-auto max-w-5xl px-6 pb-16 pt-28">
    <section class="rounded-3xl border border-amber-200 bg-white p-8 shadow-sm">
      <h1 class="text-4xl font-bold text-orange-900">FAQ</h1>
      <p class="mt-3 text-stone-700">Ответы на часто задаваемые вопросы о помощи, волонтерстве и пристройстве животных.</p>
    </section>

    <section class="mt-10 space-y-3" id="faq-list">
      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Как взять питомца из приюта?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Выберите питомца в каталоге, заполните заявку на взятие, дождитесь обратной связи координатора и пройдите согласование условий.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Можно ли помочь, если я не могу быть волонтером?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Да. Вы можете поддержать нас финансово, передать вещи, помочь транспортом или профессиональными услугами.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Какие документы нужны для пристройства?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Обычно нужен паспорт и контактные данные. В отдельных случаях подписывается договор ответственного содержания.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Как быстро рассматриваются заявки?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">В среднем 1-3 дня. Срок зависит от загруженности команды и необходимости дополнительных уточнений.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Можно ли привезти корм и вещи лично?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Да, обязательно согласуйте время с координатором через страницу контактов, чтобы мы могли принять помощь без задержек.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Как стать волонтером и выбрать роль?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Заполните заявку на волонтерство, укажите желаемую роль и количество свободного времени. Координатор предложит подходящее направление.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Что делать, если я нашел животное на улице?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Позвоните на горячую линию и, если возможно, сфотографируйте животное и его местоположение. Координатор подскажет дальнейшие шаги и варианты экстренной помощи.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Можно ли стать временной передержкой?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Да. В заявке на волонтерство выберите направление "Передержка". Мы уточним ваши условия проживания и подберем животное с учетом ваших возможностей.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Как узнать, на что ушли пожертвования?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Мы публикуем регулярные финансовые и деятельностные отчеты: лечение, корм, передержки, закрытые сборы и адресная помощь конкретным подопечным.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Есть ли испытательный срок перед окончательным пристройством?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Да, в ряде случаев мы согласовываем адаптационный период. Это помогает животному и семье комфортно пройти первые недели вместе.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Можно ли помогать удаленно?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Да. Нужна помощь с текстами, дизайном, соцсетями, обработкой заявок, аналитикой и поддержкой информационных кампаний.</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Какие вещи сейчас наиболее нужны приюту?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Чаще всего нужны корм, пеленки, наполнитель, переноски, поводки, шлейки, миски и расходные материалы для ухода. Актуальный список есть на странице "Как помочь".</div>
      </article>

      <article class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <button class="faq-toggle flex w-full items-center justify-between px-5 py-4 text-left font-semibold text-stone-900" type="button">
          <span>Как быстро вы отвечаете в соцсетях и на почту?</span>
          <span class="faq-icon text-xl text-orange-800">+</span>
        </button>
        <div class="faq-content hidden border-t border-amber-100 px-5 py-4 text-stone-700">Обычно в течение одного рабочего дня. Срочные случаи лучше передавать по телефону горячей линии.</div>
      </article>
    </section>
  </main>

  <script>
    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    menuButton.addEventListener('click', () => {
      mobileMenu.classList.toggle('hidden');
    });

    const faqButtons = document.querySelectorAll('.faq-toggle');
    faqButtons.forEach((button) => {
      button.addEventListener('click', () => {
        const content = button.nextElementSibling;
        const icon = button.querySelector('.faq-icon');
        const isHidden = content.classList.contains('hidden');
        content.classList.toggle('hidden');
        icon.textContent = isHidden ? '−' : '+';
      });
    });
  </script>
</body>
</html>