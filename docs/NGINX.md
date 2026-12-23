# Worldframe — Nginx + Lynceus deploy

Инструкция по выкладке сайта и кампаний. Корень веба — Laravel `public/`. Zip кампании в `public/` не кладётся. Отдельный `location` на каждый slug не нужен.

Прод-путь из `docs/DEPLOY.md`:

```text
/var/www/ex_worldframe_news/data/www/worldframe.news
```

## Маршруты

| URL | Куда |
| --- | --- |
| `/article/{slug}` | Laravel, публичная статья, без gate |
| `/article/{slug}/index.html` | Laravel, публичный алиас статьи |
| `/articles/{slug}` | `public/index.php` → `lynceus-gate/{slug}/` |
| `/articles/{slug}/index.html` | тот же gate |
| `/articles/{slug}?clo=verdict_update` | тот же `index.php`, query нельзя терять |
| `/assets/js/*.js` | сначала файл из `public/assets/js`, иначе `index.php` |
| `/lynceus-gate/...` | снаружи не открывается |

`/article/{slug}` всегда открыт. Hard/include рисует white внутри запроса `/articles/{slug}`, адрес в строке браузера не меняется. Allow остаётся 302.

## Раскладка на диске

```text
worldframe.news/
  public/                 # document root
    index.php
    assets/js/            # после news:lynceus-publish-assets
  lynceus-gate/
    render_white.php      # общий renderer, не удалять
    {slug}/               # zip одной кампании
      index.php
      storage/verdicts/   # сохранять при перезаливке
      assets/js/
```

Одна статья = одна кампания = одна папка `lynceus-gate/{slug}/`.

Кампания в ЛК:

- Integration: Front Controller
- Target: Redirect + URL оффера
- White: `/article/{slug}`, `/articles/{slug}/`, `/articles/{slug}/index.html` или полный URL этих path
- White render: **include**

На ЛК удобнее путь. Полный URL тоже можно: сохраняется только path, gate открывает его на своём host.

## Nginx сам отдаёт сайт (root + php-fpm)

Подставьте путь, сокет PHP и сертификат.

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name worldframe.news www.worldframe.news;
    return 301 https://worldframe.news$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name worldframe.news www.worldframe.news;

    root /var/www/ex_worldframe_news/data/www/worldframe.news/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/worldframe.news/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/worldframe.news/privkey.pem;

    client_max_body_size 32M;

    # Публичная статья. Файла /article/... в public нет, Laravel заберёт через location /.
    location ^~ /article/ {
        try_files $uri /index.php?$query_string;
    }

    # Кампания. try_files требует минимум 2 аргумента: файл для проверки и fallback.
    # Первый путь заведомо не существует, поэтому запрос всегда уходит в index.php.
    location ^~ /articles/ {
        try_files /__lynceus_gate /index.php?$query_string;
    }

    # JS гейта: статика после публикации, иначе PHP из zip.
    location ^~ /assets/js/ {
        try_files $uri /index.php?$query_string;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param QUERY_STRING $query_string;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Проверка и reload:

```bash
sudo nginx -t && sudo systemctl reload nginx
```

Сокет замените на свой: `ls /run/php/` или путь панели.

## Nginx спереди, PHP на Apache

Так часто бывает в ISPmanager. `try_files` и deny zip пишутся на том сервере, где `root` = `public/`. Внешний Nginx только проксирует и не режет query:

```nginx
location / {
    proxy_pass http://127.0.0.1:81;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_pass_request_headers on;
}
```

На Apache уже есть `public/.htaccess`: любой несуществующий путь, включая `/articles/{slug}`, уходит в `index.php`. Отдельные rewrite на slug не нужны.

Нельзя:

- ставить `root` на `lynceus-gate` или на корень Laravel
- делать `alias` на `lynceus-gate`
- писать `try_files $uri /index.php` без `?$query_string` — сломается `clo=verdict_update`

## Выкладка кампании

1. Скачать zip кампании из ЛК. После смены runtime / token / Logger URL zip скачать заново.
2. В Worldframe: Admin → статья → Edit → **Upload and unpack**. Архив сам распакуется в `lynceus-gate/{slug статьи}/`. Либо вручную распаковать туда же, не в `public/` и не в корень `lynceus-gate/`.
3. При перезаливке `storage/verdicts/` сохраняется.
4. Оставить `lynceus-gate/render_white.php`.
5. Загрузка из админки сама копирует JS. Если zip клали вручную:

```bash
cd /var/www/ex_worldframe_news/data/www/worldframe.news
php artisan news:lynceus-publish-assets
```

PHP-процесс должен читать gate и писать в `lynceus-gate/` и `public/assets/js/`:

```text
.../worldframe.news/public/index.php
.../worldframe.news/lynceus-gate/render_white.php
.../worldframe.news/lynceus-gate/{slug}/index.php
```

Если каталог gate нестандартный:

```env
LYNCEUS_GATE_PATH=/var/www/worldframe.news/lynceus-gate
```

## Проверка

```bash
# публичная статья — 200, HTML Worldframe
curl -sI 'https://worldframe.news/article/SLUG'

# кампания без zip — 503, текст "Lynceus gate is not deployed."
curl -sI 'https://worldframe.news/articles/SLUG'

# query дошёл до PHP
curl -sI 'https://worldframe.news/articles/SLUG?utm_source=test&clo=verdict_update'

# zip с диска снаружи не открывается
curl -sI 'https://worldframe.news/lynceus-gate/SLUG/index.php'
```

Ожидание:

- `/article/SLUG` = 200
- `/articles/SLUG` после выкладки zip = ответ кампании (white или 302), в браузере остаётся `/articles/SLUG`
- прямой URL zip = 404

Если `/articles/SLUG` открывает статью как `/article/SLUG`, запрос не попал в `index.php`: нет `location /` + `try_files`, либо Apache `.htaccess` не применяется.
