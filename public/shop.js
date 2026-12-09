const byId = (id) => document.getElementById(id);
const money = new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 });
const order = byId('order');
const status = byId('order-status');
const cartKey = 'bureau-cart-v1';
let products = [];
let cart = {};
let lastRequest;
let busy = false;

try {
  const saved = JSON.parse(localStorage.getItem(cartKey));
  if (saved && typeof saved === 'object' && !Array.isArray(saved)) cart = saved;
} catch {
  cart = {};
}

function element(tag, text, className) {
  const node = document.createElement(tag);
  if (text !== undefined) node.textContent = text;
  if (className) node.className = className;
  return node;
}

function change(id, delta) {
  if (busy) return;
  const quantity = (cart[id] ?? 0) + delta;
  if (quantity > 20) return;
  if (quantity > 0) cart[id] = quantity;
  else delete cart[id];
  status.textContent = '';
  renderCart();
}

function renderCatalog() {
  const query = byId('search').value.trim().toLocaleLowerCase('ru');
  const category = byId('category').value;
  const matches = products.filter((p) => (!category || p.category === category)
    && `${p.name} ${p.description}`.toLocaleLowerCase('ru').includes(query));
  byId('catalog-status').textContent = matches.length ? '' : 'Товары не найдены.';
  byId('products').replaceChildren(...matches.map((p) => {
    const card = element('article', undefined, 'product');
    const art = element('div', p.mark, `art ${p.tone}`);
    art.setAttribute('aria-hidden', 'true');
    const button = element('button', 'В корзину');
    button.setAttribute('aria-label', `В корзину: ${p.name}`);
    button.addEventListener('click', () => change(p.id, 1));
    card.append(art, element('h3', p.name), element('p', p.description), element('strong', money.format(p.price)), button);
    return card;
  }));
}

function renderCart() {
  try { localStorage.setItem(cartKey, JSON.stringify(cart)); } catch {}
  const selected = products.filter((p) => cart[p.id] > 0);
  byId('count').textContent = selected.reduce((sum, p) => sum + cart[p.id], 0);
  byId('total').textContent = selected.length ? `Итого: ${money.format(selected.reduce((sum, p) => sum + p.price * cart[p.id], 0))}` : 'Корзина пока пуста.';
  order.hidden = !selected.length;
  byId('items').replaceChildren(...selected.map((p) => {
    const row = element('li');
    const controls = element('div', undefined, 'quantity');
    for (const [label, delta] of [['−', -1], ['+', 1]]) {
      const button = element('button', label);
      button.type = 'button';
      button.disabled = busy || (delta === 1 && cart[p.id] >= 20);
      button.setAttribute('aria-label', `${delta < 0 ? 'Уменьшить' : 'Увеличить'} количество: ${p.name}`);
      button.addEventListener('click', () => change(p.id, delta));
      if (delta === 1) controls.append(element('span', cart[p.id]));
      controls.append(button);
    }
    row.append(element('span', p.name), controls);
    return row;
  }));
}

byId('search').addEventListener('input', renderCatalog);
byId('category').addEventListener('change', renderCatalog);
order.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (busy) return;
  const form = new FormData(order);
  const items = Object.entries(cart).map(([id, quantity]) => ({ id, quantity }));
  if (!items.length) return;
  const details = JSON.stringify({ name: form.get('name'), email: form.get('email'), items });
  if (lastRequest?.details !== details) {
    const key = Array.from(crypto.getRandomValues(new Uint8Array(16)), (value) => value.toString(16).padStart(2, '0')).join('');
    lastRequest = { details, key };
  }
  busy = true;
  order.querySelector('button').disabled = true;
  status.textContent = 'Сохраняем заказ…';
  renderCart();
  try {
    const response = await fetch('api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...JSON.parse(details), key: lastRequest.key }),
    });
    const data = await response.json();
    if (!response.ok) {
      if (response.status === 409) lastRequest = undefined;
      throw new Error(data.error);
    }
    cart = {};
    lastRequest = undefined;
    order.reset();
    status.textContent = `Заказ №${data.reference} принят. Сумма: ${money.format(data.total)}.`;
  } catch (error) {
    status.textContent = error instanceof TypeError ? 'Связь прервалась. Попробуйте ещё раз.' : error.message;
  } finally {
    busy = false;
    order.querySelector('button').disabled = false;
    renderCart();
  }
});

try {
  const response = await fetch('api.php');
  if (!response.ok) throw new Error();
  ({ products } = await response.json());
  cart = Object.fromEntries(products.filter((p) => Number.isInteger(cart[p.id]) && cart[p.id] > 0 && cart[p.id] <= 20).map((p) => [p.id, cart[p.id]]));
  for (const category of new Set(products.map((p) => p.category))) {
    byId('category').append(new Option(category, category));
  }
  renderCatalog();
  renderCart();
} catch {
  byId('catalog-status').textContent = 'Каталог недоступен. Обновите страницу через минуту.';
}
