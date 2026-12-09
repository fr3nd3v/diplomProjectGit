<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Бюро вещей — магазин для рабочего стола</title>
  <link rel="stylesheet" href="style.css">
  <script type="module" src="shop.js"></script>
</head>
<body>
  <header class="top wrap">
    <a class="brand" href="./">Бюро вещей</a>
    <a href="#cart">Корзина <span id="count">0</span></a>
  </header>
  <main class="wrap">
    <section class="intro">
      <p>Канцелярия и аксессуары</p>
      <h1>Порядок<br>на столе.</h1>
      <a href="#catalog">Смотреть каталог ↓</a>
    </section>
    <div class="layout">
      <section id="catalog">
        <h2>Каталог</h2>
        <div class="filters">
          <label>Поиск <input id="search" type="search" placeholder="Например, блокнот"></label>
          <label>Категория <select id="category"><option value="">Все товары</option></select></label>
        </div>
        <p id="catalog-status" role="status"></p>
        <div id="products" class="products"></div>
      </section>
      <aside id="cart">
        <h2>Корзина</h2>
        <ul id="items"></ul>
        <p id="total"></p>
        <form id="order" hidden>
          <label>Ваше имя <input name="name" autocomplete="name" required maxlength="100"></label>
          <label>Эл. почта <input name="email" type="email" autocomplete="email" required maxlength="254"></label>
          <button>Оформить заказ</button>
        </form>
        <p id="order-status" role="status"></p>
      </aside>
    </div>
  </main>
  <footer class="wrap">Бюро вещей · Учебный магазин</footer>
</body>
</html>
