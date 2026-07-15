# Project Setup Guide

## Install workflow

```bash
git clone <repo_url> project
cd project
```

переключиться на мою текущую ветку с кодом, он пока не в ветке main
```bash
git checkout feature/auth-tree
```

### Настроить .env для докера:
```bash
cp docker_rent/.env.example docker_rent/.env
```

### Поднять Docker (nginx, php-fpm, mysql, phpmyadmin). Первый запуск после clone:
Все команды докера выполнять в директории docker_rent

```bash
cd docker_rent
docker compose up -d --build  (скачать образ и сборка при первом запуске)
```
### Проверить что все контейнеры запустились.

### Последующие запуски:
```bash
 docker compose up -d 
```

### Зайти в PHP контейнер:
```bash
docker compose exec php-fpm bash
```

### Установить PHP зависимости внутри PHP контейнера:
```bash
composer install
```

### Настроить Laravel
```bash
cp .env.example .env
php artisan key:generate (если не появился)
```

### Настроить env

значения для базы взять из docker_rent/.env

заменить эти:
APP_LOCALE=ru
DB_PORT=3306

### Настроить базу
```bash
php artisan migrate
```

### Выйти из контейнера:
```bash
exit

### На хосте(в корне проекта) установить фронтенд зависимости
```bash
npm install
npm run build
```

### запустить Vite: из корневой папки
```bash

npm run dev - для разработки

npm run build - Для отправки на сервер / Продакшн (Деплой) . один раз компилирует весь ваш код, минифицирует его (сжимает, удаляет пробелы), оптимизирует для быстрой загрузки.
```
php artisan orchid:admin admin email@admin.com password

### Для админки 

```
cd docker_rent
docker compose exec php-fpm bash
php artisan orchid:admin имя_пользователя email@example.com пароль

```

Laravel: http://localhost:92
         http://localhost:92/admin/
            admin@admin.com
            password admin

phpmyadmin: http://localhost:8082 


 -- если ошибка на права доступа
 tempnam(): file created in the system's temporary directory

 ```bash
 docker compose exec php-fpm bash 
 chown -R www-data:www-data /application/storage
 chmod -R 775 /application/storage
 php artisan config:clear
 php artisan cache:clear
 exit

 docker compose down
 docker compose up -d
 ```
 -----

 (Всегда останавливайте проект командой docker compose down перед крупными изменениями в докер файлах.)


******

## После установки при последующем запуске проекта, чтобы запустить его:

```bash
cd docker_rent
docker compose up -d 
cd ../ 
npm run dev
```
 *****


если :

поменяли Dockerfile
добавили PHP extension
изменили nginx config в image
обновили структуру контейнеров

то 
```bash
docker compose up -d --build
```



Библиотеки

https://github.com/aimeos/laravel-nestedset

https://marcantondahmen.github.io/sortable-tree/#getting-started
https://github.com/marcantondahmen/sortable-tree#getting-started


***********

GitHub Flow: простота для непрерывной поставки

 Правило одно: main всегда готов к деплою, новые фичи — в короткоживущих ветках через PR.

main     ●──────────────────────●──────────────●
          \                   /  \            /
feature   ─●──●──●──●──●──●──    ─●──●──●──●─
                               PR              PR

    Создаёте ветку от main с понятным именем (fix/login-timeout, feat/dark-mode)
    Коммитите, открываете Pull Request — это точка обсуждения и code review
    После approve'а и прохождения CI — мёрж в main и деплой

Шаг 1: Актуализация локального кода
Перед началом любой задачи переключитесь на main и заберите свежие изменения, которые успел внести ваш напарник:

```
git checkout main
git pull origin main

```

Шаг 2: Создание новой ветки
Создайте ветку под конкретную задачу. Называйте ветки понятно: feature/название или bugfix/название.

```
git checkout -b feature/user-auth

```

Шаг 3: Разработка и коммиты

Пишите код и делайте коммиты по мере выполнения логических частей задачи:

```
git add .
git commit -m "Добавил форму валидации email"

```

Шаг 4: Отправка ветки на GitHub
Когда задача готова (или вы хотите показать промежуточный результат напарнику), отправьте ветку на удаленный сервер:

```

git push -u origin feature/my-first-task

```
Флаг -u (или --set-upstream) нужен только в самый первый раз. Он связывает вашу локальную ветку с сервером. В следующий раз достаточно будет писать просто git push origin feature/my-first-task  или git push

Пока вы работаете в своей персональной ветке (например, feature/my-first-task), вы можете коммитить и пушить код в любом состоянии: недописанный, непроверенный или с ошибками. Напарник не увидит этот код в главной ветке main, пока вы не создадите Pull Request.


Шаг 5: Создание Pull Request (PR)

    1. Зайдите на GitHub в ваш репозиторий.
    2. Сверху появится желтая плашка с кнопкой Compare & pull request — нажмите её.
    3. Опишите кратко, что сделано. В правой колонке в поле Reviewers выберите вашего напарника.
    4. Нажмите Create pull request.

Шаг 6: Ревью и слияние (Merge)

    1. Ваш напарник получает уведомление, заходит в PR, проверяет код на вкладке Files changed и оставляет комментарии, если нужно.
    2. Если всё отлично, напарник нажимает Approve (Одобрить).
    3. После этого внизу PR станет активной зеленая кнопка Merge pull request — нажмите её, и код зальется в main.

Шаг 7: Наведение порядка
Удалите ветку на GitHub (нажав кнопку Delete branch прямо в закрытом PR) и у себя на компьютере:

```
git checkout main
git pull origin main
git branch -d feature/user-auth

```


Что делать, если возник конфликт слияния (Merge Conflict)?
Если редактировали один и тот же файл, GitHub не позволит нажать кнопку Merge. Разрешить конфликт проще всего локально:
    1. Находясь в своей ветке (feature/user-auth), затяните изменения из main:
    ```
       git pull origin main
    ```
    2. Git покажет, в каких файлах есть конфликты. Откройте эти файлы в редакторе кода (например, VS Code).
    3. Выберите, какой код оставить (ваш, напарника или объединить оба варианта) с помощью встроенных кнопок в редакторе.
    4. Сохраните файлы, сделайте финальный коммит и пуш:
    ```
       git add .
       git commit -m "Разрешил конфликты с main"
       git push origin feature/user-auth
    ```
    5. Кнопка Merge на GitHub снова станет зеленой!


****
можете сами создавать Pull Request для своих веток. Более того, в GitHub Flow это стандартный шаг: разработчик, который написал код, сам оформляет PR, а напарника просто указывает в правой колонке как Reviewer (Рецензента). Вы даже можете создать PR со статусом Draft (черновик), если код еще в процессе, но вы хотите показать его напарнику.

***

Инструкция как скачать  ветку:

Шаг 1: Обновить информацию о ветках

```
git fetch origin

```

Шаг 2: Переключиться на ветку

```
git checkout feature/my-first-task

```
Шаг 3: Проверка кода

Советы для командной работы:

Если вы дописываете код в процессе проверки: Когда напарник уже сидит в вашей ветке, а вы запушили туда новые изменения через git commit --amend (с силой) или обычным коммитом, напарнику нужно просто обновить её у себя командой:

```
git pull origin feature/my-first-task --rebase

```
Не коммитить в чужую ветку без спроса: Напарник может вносить правки в вашу ветку, но лучше делать это только после устного согласования, чтобы вы случайно не перезаписали работу друг друга.


Ошибки

1)
Illuminate\Foundation\ViteManifestNotFoundException
vendor/laravel/framework/src/Illuminate/Foundation/Vite.php:960
Vite manifest not found at: /application/public/build/manifest.json

Выполнить
```
npm run build
```





