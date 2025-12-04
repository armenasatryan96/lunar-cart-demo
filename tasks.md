# Laravel 11 + Lunar Core Cart Drawer Tasks

Goal:  
Implement a minimal demo storefront using **Laravel 11** + **Lunar Core** where the shopping cart is displayed as a slide-in drawer from the right side of the screen.  
Frontend must be implemented without any CSS or JavaScript frameworks (no Tailwind, Bootstrap, Alpine, Vue, React, etc). Only plain CSS, plain JS, and Blade templates.  
Backend must be covered with unit and feature tests, and have basic Swagger (OpenAPI) documentation for cart endpoints.  
Admin panel (Filament / Lunar admin) **is not used** in this project – all data для демо создаются сидерами / через БД.

## 3. Minimal storefront routing

Нужен минимальный storefront без админки.

- [ ] Создать `StorefrontController` (или аналогичный) с минимум:
  - `index()` – список товаров.
  - `product()` – страница товара (по желанию, можно опустить).

- [ ] Создать отдельный `CartController` для операций с корзиной.

- [ ] Определить маршруты в `routes/web.php` (UI + HTML):

  - `GET /` → `StorefrontController@index` (листинг товаров).
  - Опционально `GET /product/{product}` → страница товара.

- [ ] Определить API-маршруты корзины в `routes/api.php`:

  - `POST /api/cart/lines` – добавить позицию в корзину.
  - `PATCH /api/cart/lines/{line}` – изменить количество.
  - `DELETE /api/cart/lines/{line}` – удалить позицию.
  - `DELETE /api/cart` – очистить корзину.
  - `GET /api/cart/summary` – вернуть JSON-сводку корзины (для drawer).

- [ ] Присвоить маршрутам имена (например, `cart.lines.store`, `cart.lines.update` и т.д.) – это удобно для тестов и Swagger.

---

## 4. Sample catalog data (using Lunar Core models)

Нужны демо-товары, которые можно класть в корзину.

- [ ] Создать сидер `database/seeders/DemoStoreSeeder.php`.

- [ ] В этом сидере:
  - [ ] Создать минимум 1 `Channel` и сделать его дефолтным.
  - [ ] Создать минимум 1 `Currency` (например, USD).
  - [ ] Создать минимум 1 `ProductType` (например, "Default").
  - [ ] Создать минимум 3 `Product` с:
    - названием, slug,
    - привязкой к типу продукта и каналу.
  - [ ] Для каждого продукта создать хотя бы 1 `ProductVariant` с:
    - SKU,
    - ценой,
    - остатком,
    - привязкой к продукту и валюте.

  - [ ] Убедиться, что варианты помечены как публикуемые/доступные для покупки.

- [ ] Зарегистрировать сидер в `DatabaseSeeder` и выполнить:
  ```bash
  php artisan db:seed --class=DemoStoreSeeder
  ```

- [ ] В `StorefrontController@index` загрузить продукты с их дефолтным вариантом и ценой через модели Lunar.

---

## 5. Cart backend using Lunar CartSession

Корзина полностью на Lunar Core, без своих таблиц.

- [ ] Использовать фасад `Lunar\Facades\CartSession` для текущей корзины:
  - Корзина должна быть привязана к сессии гостя.

- [ ] Реализовать метод `CartController@store` ("Add to cart"):
  - Маршрут: `POST /api/cart/lines`.
  - Тело запроса: `variant_id`, `quantity` (по умолчанию 1).
  - Найти `Lunar\Models\ProductVariant` по `variant_id`.
  - Вызвать `CartSession::addLines([...])` или аналогичный метод для добавления позиции:
    - `purchasable` → вариант продукта,
    - `quantity` → количество.
  - Ответ: JSON с обновлённым состоянием корзины (items, totals, count).

- [ ] Реализовать `CartController@update` ("Update quantity"):
  - Маршрут: `PATCH /api/cart/lines/{line}`.
  - Получить текущую корзину: `CartSession::current()`.
  - Найти строку по `line` (ID строки).
  - Обновить количество (если 0 – удалить строку).
  - Пересчитать корзину через методы Lunar.
  - Ответ: JSON с обновлённым состоянием корзины.

- [ ] Реализовать `CartController@destroyLine` ("Remove line"):
  - Маршрут: `DELETE /api/cart/lines/{line}`.
  - Удалить строку из текущей корзины.
  - Пересчитать totals.
  - Ответ: JSON с корзиной.

- [ ] Реализовать `CartController@clear` ("Clear cart"):
  - Маршрут: `DELETE /api/cart`.
  - Очистить корзину (например, `CartSession::forget(delete: true)`).
  - Ответ: пустая корзина (items = [], totals = 0, count = 0).

- [ ] Реализовать `CartController@summary`:
  - Маршрут: `GET /api/cart/summary`.
  - Вернуть JSON вида:
    ```json
    {
      "items": [
        {
          "id": 1,
          "product_title": "Product name",
          "variant_sku": "SKU-1",
          "quantity": 2,
          "unit_price": "10.00",
          "line_total": "20.00"
        }
      ],
      "totals": {
        "subtotal": "20.00",
        "tax": "0.00",
        "total": "20.00"
      },
      "count": 2
    }
    ```

---

## 6. Blade layout and basic cart drawer markup

Без CSS/JS-фреймворков – чистый Blade, HTML, CSS, JS.

- [ ] Создать основной layout `resources/views/layouts/app.blade.php`:
  - `<header>` с логотипом/названием.
  - Кнопка "Cart" в header с:
    - иконкой текста,
    - счётчиком товаров (`<span id="cart-count">`).
  - `<main>` для контента.

- [ ] Добавить в layout разметку overlay + drawer:

  ```html
  <button id="cart-toggle">
      Cart (<span id="cart-count">0</span>)
  </button>

  <div id="cart-overlay" class="cart-overlay"></div>

  <aside id="cart-drawer" class="cart-drawer">
      <div class="cart-header">
          <h2>Cart</h2>
          <button id="cart-close" type="button">×</button>
      </div>

      <div class="cart-body" id="cart-body">
          <!-- Cart items will be injected here -->
      </div>

      <div class="cart-footer">
          <div class="cart-total-row">
              <span>Total:</span>
              <span id="cart-total">0</span>
          </div>
          <button class="cart-checkout-button" type="button">Checkout</button>
      </div>
  </aside>
  ```

- [ ] При необходимости вынести drawer в `resources/views/partials/cart-drawer.blade.php` и подключить в layout.

---

## 7. Plain CSS for slide-in drawer and responsive layout

Весь CSS свой.

- [ ] Создать файл `public/css/app.css` (либо через Vite, но без Tailwind/Bootstrap).
- [ ] Подключить его в `<head>` layout'а.

- [ ] Базовая вёрстка:
  - Header с flex для выравнивания.
  - Grid или flex-сетка продуктов, адаптирующаяся по ширине.
  - Простые стили типографики.

- [ ] Стили overlay + drawer:

  - `.cart-overlay`:
    - `position: fixed; top: 0; left: 0; width: 100%; height: 100vh;`
    - фон `rgba(0,0,0,0.4)`,
    - изначально `opacity: 0; pointer-events: none; transition: opacity 0.2s;`.

  - `.cart-drawer`:
    - `position: fixed; top: 0; right: 0; height: 100vh;`
    - `width: 100%;` на маленьких экранах,
    - фиксированная ширина (напр. 380px) на десктопе,
    - фон белый, тень слева,
    - `transform: translateX(100%); transition: transform 0.2s;`.

  - `.cart-overlay.open`:
    - `opacity: 1; pointer-events: auto;`.

  - `.cart-drawer.open`:
    - `transform: translateX(0);`.

- [ ] Медиа-запросы:
  - `< 640px` – drawer 100% ширины,
  - `>= 640px` – фиксированная ширина справа.

---

## 8. Vanilla JavaScript for drawer behavior and cart updates

Только чистый JS.

- [ ] Создать `public/js/app.js` (или Vite entry).
- [ ] Подключить перед `</body>` в layout'е: `<script src="/js/app.js"></script>` (путь скорректировать).

- [ ] Логика открытия/закрытия drawer:

  - На `click` по `#cart-toggle`:
    - добавить класс `.open` к `#cart-drawer` и `#cart-overlay`,
    - сделать `fetch('/api/cart/summary')` и отрендерить содержимое.

  - На `click` по `#cart-close` или `#cart-overlay`:
    - убрать `.open` у drawer и overlay.

- [ ] Добавление в корзину:

  - На странице листинга у каждого товара — форма:

    ```html
    <form class="add-to-cart-form">
        <input type="hidden" name="variant_id" value="...">
        <input type="number" name="quantity" value="1" min="1">
        <button type="submit">Add to cart</button>
        @csrf
    </form>
    ```

  - JS:
    - `event.preventDefault()`,
    - `fetch('/api/cart/lines', { method: 'POST', body: FormData, headers: { 'Accept': 'application/json' } })`,
    - по ответу обновить:
      - `#cart-count`,
      - содержимое drawer (через `summary`),
      - при первом добавлении можно сразу открыть drawer.

  - Fallback при отключенном JS – можно сделать отдельные HTML-роуты, но не обязательно для теста.

- [ ] Обновление количества:

  - В drawer у каждой позиции:
    - `<input type="number" data-line-id="...">` или кнопки +/–.
  - При изменении:
    - `fetch('/api/cart/lines/{lineId}', { method: 'PATCH', body: { quantity }, ... })`,
    - после успеха перерисовать summary.

- [ ] Удаление позиции:

  - Кнопка "Remove" с `data-line-id`,
  - `fetch('/api/cart/lines/{lineId}', { method: 'DELETE' })`,
  - обновить drawer и счётчик.

---

## 9. Product listing page

- [ ] Создать `resources/views/storefront/index.blade.php`.

- [ ] В `StorefrontController@index`:
  - загрузить продукты и их дефолтные варианты/цены,
  - передать в шаблон.

- [ ] В шаблоне:
  - вывести grid продуктов,
  - у каждого:
    - название,
    - цена,
    - простое изображение / плейсхолдер,
    - форма "Add to cart".

- [ ] Проверить адаптивность (mobile/tablet/desktop).

---

## 10. Unit and feature tests

### 10.1 Unit tests

- [ ] Создать юнит-тест, например `tests/Unit/Cart/CartCalculationsTest.php`.

- [ ] Если есть обёртка `App\Services\CartService` над Lunar-логикой:
  - протестировать её публичные методы (`add`, `update`, `remove`, `clear`, `summary`).

- [ ] Сценарии:
  - добавление одной позиции → корректные subtotal/total,
  - добавление нескольких разных позиций → корректный пересчёт,
  - изменение количества → изменяется сумма строки и общая сумма,
  - удаление строки → корректные totals и count,
  - очистка корзины → totals=0, count=0.

### 10.2 Feature tests

- [ ] Создать `tests/Feature/CartEndpointsTest.php`.

- [ ] Сценарии через HTTP:

  - `POST /api/cart/lines`:
    - при наличии демо-товара/варианта,
    - статус 200,
    - наличие записи корзины и строки в БД (через модели Lunar),
    - корректный JSON-ответ.

  - `PATCH /api/cart/lines/{line}`:
    - изменение quantity,
    - проверка обновлённых данных в БД и totals.

  - `DELETE /api/cart/lines/{line}`:
    - удаление строки,
    - проверка, что строка отсутствует.

  - `DELETE /api/cart`:
    - удаление всех строк корзины.

  - `GET /api/cart/summary`:
    - проверка структуры JSON (`items`, `totals`, `count`),
    - корректность данных для демо-позиций.

- [ ] Запустить тесты:
  ```bash
  php artisan test
  ```

---

## 11. Swagger (OpenAPI) documentation for cart endpoints

Используем `darkaonline/l5-swagger`.

### 11.1 Установка

- [ ] Установить пакет:
  ```bash
  composer require darkaonline/l5-swagger
  ```

- [ ] Опубликовать конфиг и вьюхи:
  ```bash
  php artisan vendor:publish --provider="L5Swagger\L5SwaggerServiceProvider"
  ```

- [ ] Настроить `config/l5-swagger.php`:
  - заголовок/описание API,
  - список путей для сканирования аннотаций (`app/Http/Controllers`).

### 11.2 Аннотации в `CartController`

- [ ] Для `POST /api/cart/lines`:
  - summary/description,
  - body: `variant_id` (int, required), `quantity` (int, optional),
  - ответы: 200 (summary JSON), 422.

- [ ] Для `PATCH /api/cart/lines/{line}`:
  - параметр `line` в path,
  - body: `quantity`,
  - ответ: обновлённый summary.

- [ ] Для `DELETE /api/cart/lines/{line}`:
  - path-параметр,
  - ответ: 200/204 с новой summary или пустым телом.

- [ ] Для `DELETE /api/cart`:
  - очистка корзины,
  - ответ: пустая корзина.

- [ ] Для `GET /api/cart/summary`:
  - ответ: описание структуры `items`, `totals`, `count`.

- [ ] Опционально описать схемы `CartItem`, `CartTotals`, `CartSummary` в components.

### 11.3 Генерация и просмотр

- [ ] Сгенерировать OpenAPI:

  ```bash
  php artisan l5-swagger:generate
  ```

- [ ] Проверить UI по адресу (по умолчанию):

  ```text
  http://localhost:8000/api/documentation
  ```

- [ ] Убедиться, что все описанные эндпоинты соответствуют реальным маршрутам.

---

## 12. Final cleanup and documentation

- [ ] Добавить `README.md` с описанием:
  - как установить зависимости,
  - как настроить `.env` и БД,
  - как выполнить `php artisan migrate` и `php artisan db:seed --class=DemoStoreSeeder`,
  - как запустить приложение (`php artisan serve`),
  - кратко описать функционал cart drawer,
  - явно указать, что админка Lunar/Filament не используется, все данные демо создаются сидером,
  - как запустить тесты (`php artisan test`),
  - как сгенерировать и посмотреть Swagger.

- [ ] Убедиться, что:
  - на storefront **нет** CSS/JS-фреймворков (Tailwind/Bootstrap/Vue/React и т.д.),
  - все формы/запросы, меняющие состояние корзины, защищены CSRF,
  - unit и feature тесты проходят,
  - Swagger-документация в актуальном состоянии,
  - cart drawer корректно работает на мобильных и десктопах,
  - все операции с корзиной используют модели и фасады Lunar Core.
