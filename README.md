# Метка — система управления курьерскими доставками

Учебный проект: веб-панель диспетчера на Laravel и мобильное приложение курьера на Flutter.

## Возможности

- создание и редактирование заказов и курьеров;
- выбор места доставки на карте с автоматическим определением адреса;
- отображение курьеров на линии и сортировка по расстоянию до заказа;
- передача GPS-координат из мобильного приложения;
- маршрут курьера до точки доставки в приложении и веб-панели;
- автоматическое обновление положения курьера;
- автоматическая проверка новых заказов и уведомления внутри приложения;
- переходы статусов «Назначен» → «Принят» → «В пути» → «Доставлен»;
- история изменения статусов.

## Структура проекта

- `backend` — веб-панель и API на Laravel;
- `mobile` — приложение курьера на Flutter;

Используются бесплатные OpenStreetMap, Nominatim и публичный демонстрационный сервер OSRM. Для карт, адресов и маршрутов нужен интернет.

## 1. Требования

- PHP 8.4 или новее и Composer;
- PostgreSQL;
- Node.js и npm;
- Flutter SDK;
- Android SDK;
- Android-эмулятор или Android-телефон с поддержкой ADB.

Команды ниже рассчитаны на Windows и PowerShell. Названия эмуляторов, идентификаторы устройств, IP-адреса и пути к SDK нужно заменить на свои.

Проверка инструментов:

```powershell
php -v
composer --version
node --version
npm --version
flutter doctor
adb --version
```

## 2. Клонирование и подготовка backend

Склонируй репозиторий:

```powershell
git clone https://github.com/BigFuntic/courier-system.git
cd courier-system
```

Установи зависимости backend и создай файл окружения:

```powershell
cd backend
composer install
copy .env.example .env
```

Открой `.env` и укажи параметры своей базы PostgreSQL: имя базы, пользователя и пароль. Затем выполни:

```powershell
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
npm run build
```

Команда `db:seed` создаёт тестовых пользователей и заказы. Для уже заполненной базы повторно запускать её не нужно.

## 3. Запуск Laravel

Из папки `backend` выполни:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

### Если в пути к проекту есть кириллица

Если обычная команда не запускает сервер из-за кириллических символов в пути и установлен Laravel Herd, из папки `backend` выполни:

```powershell
& "$env:USERPROFILE\.config\herd\bin\php85\php.exe" artisan serve --host=0.0.0.0 --port=8000
```

Если установлена другая версия PHP в Herd, замени `php85` в пути на свою.

Не закрывай терминал во время работы приложения.

Веб-панель на компьютере:

```text
http://127.0.0.1:8000
```

Диспетчер после запуска seeder:

```text
Почта: dispatcher@courier.test
Пароль: password
```

## 4. Запуск приложения на эмуляторе

### Настройка Android SDK

Если Android SDK установлен в стандартную папку, переменные окружения можно задать так:

```powershell
$env:ANDROID_HOME = "$env:LOCALAPPDATA\Android\Sdk"
$env:ANDROID_SDK_ROOT = $env:ANDROID_HOME
$env:Path = "$env:ANDROID_HOME\platform-tools;$env:ANDROID_HOME\emulator;" + $env:Path
```

Если SDK находится в другом месте, замени значение `ANDROID_HOME` на свой путь.

### Запуск эмулятора

Посмотри доступные AVD:

```powershell
emulator -list-avds
```

Запусти нужный, заменив `YOUR_AVD_NAME` на его имя:

```powershell
emulator -avd YOUR_AVD_NAME -no-snapshot -no-snapshot-save -gpu swiftshader
```

После загрузки Android проверь устройства:

```powershell
adb devices
flutter devices
```

### Запуск Flutter

Открой другой терминал, перейди в папку `mobile` и выполни:

```powershell
flutter pub get
flutter run -d EMULATOR_ID --debug
```

Замени `EMULATOR_ID` на идентификатор из `flutter devices`, например `emulator-5554`.

Для эмулятора API по умолчанию доступен по адресу:

```text
http://10.0.2.2:8000
```

Курьер после запуска seeder:

```text
Почта: courier1@courier.test
Пароль: password
```

При первом запуске разреши доступ к геопозиции «При использовании приложения».

### Как задать координаты эмулятора

Используй **Extended controls → Location** в эмуляторе или команду:

```powershell
adb -s EMULATOR_ID emu geo fix 37.6156 55.7522
```

Сначала указывается долгота, затем широта. После изменения нажми «Обновить» возле статуса геопозиции или подожди автоматического обновления.

## 5. Запуск на Android-телефоне через USB

### Подготовка телефона

1. Открой «Настройки → О телефоне».
2. Несколько раз нажми «Номер сборки» для включения режима разработчика.
3. В параметрах разработчика включи «Отладка по USB».
4. Подключи телефон кабелем и подтверди запрос «Разрешить отладку?».
5. Проверь подключение:

```powershell
adb devices
```

Статус должен быть `device`, а не `unauthorized` или `offline`.

### IP компьютера

Узнай IPv4-адрес Wi-Fi адаптера:

```powershell
ipconfig
```

В дальнейших командах замени `YOUR_COMPUTER_IP` на этот адрес. Телефон и компьютер должны быть подключены к одной Wi-Fi сети. Laravel должен быть запущен с `--host=0.0.0.0`.

Проверь с телефона:

```text
http://YOUR_COMPUTER_IP:8000
```

Если Windows покажет запрос брандмауэра, разреши PHP доступ в частной сети.

### Вариант A: запуск напрямую через Flutter

Из папки `mobile`:

```powershell
flutter run -d PHONE_ID --debug --dart-define=API_BASE_URL=http://YOUR_COMPUTER_IP:8000
```

Замени `PHONE_ID` на идентификатор телефона из `flutter devices` или `adb devices`.

### Вариант B: сборка и установка APK

Из папки `mobile`:

```powershell
flutter build apk --debug --dart-define=API_BASE_URL=http://YOUR_COMPUTER_IP:8000
```

APK появится по относительному пути:

```text
build\app\outputs\flutter-apk\app-debug.apk
```

Установи его через ADB:

```powershell
adb -s PHONE_ID install -r build\app\outputs\flutter-apk\app-debug.apk
```

Можно также скопировать APK на телефон через Проводник, открыть файл и разрешить установку из неизвестных источников.

Debug APK предназначен только для разработки и демонстрации, не для публикации.

## 6. Проверка основного сценария

1. Войди в мобильное приложение как курьер и разреши геолокацию.
2. Дождись сообщения «Геопозиция передана диспетчеру».
3. Открой веб-панель диспетчера и создай заказ.
4. Выбери точку доставки и убедись, что адрес подставился автоматически.
5. Проверь янтарные метки курьеров и расстояния в списке.
6. Назначь заказ курьеру.
7. В мобильном приложении открой заказ и проверь маршрут.
8. Последовательно нажми «Принять заказ», «Начать доставку» и «Отметить доставленным».
9. Убедись, что веб-панель показывает положение курьера, маршрут, статус и историю изменений.

## 7. Частые проблемы

### Телефон не открывает сайт

Проверь:

- Laravel запущен с `--host=0.0.0.0 --port=8000`;
- используется `http://`, а не `https://`;
- указан актуальный IP компьютера;
- телефон и компьютер находятся в одной сети;
- в брандмауэре Windows разрешён PHP в частной сети;
- в роутере не включена изоляция клиентов Wi-Fi.

### Эмулятор не подключается к API

```powershell
adb -s EMULATOR_ID shell toybox nc -z -w 3 10.0.2.2 8000
```

Если подключения нет, перезапусти Laravel и проверь, что порт `8000` свободен. При проблемах с сетью эмулятора закрой его и запусти заново с `-no-snapshot -no-snapshot-save`.

### Геопозиция не определяется

- Включи GPS на устройстве.
- Разреши приложению доступ к геопозиции в настройках Android.
- На эмуляторе задай координаты через `adb emu geo fix` или Extended controls.
- Нажми «Обновить» на экране заказов.

### OSRM не строит маршрут из-за сертификата PHP

Укажи в `php.ini` путь к актуальному CA bundle. Для стандартной установки Git for Windows настройки могут выглядеть так:

```ini
curl.cainfo = "C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt"
openssl.cafile = "C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt"
```

Если Git установлен в другую папку, замени путь на свой. Можно также использовать другой доверенный набор корневых сертификатов. Не отключай проверку SSL. После изменения `php.ini` перезапусти Laravel.

Публичный OSRM не требует оплаты и API-ключа, но не гарантирует постоянную доступность. При временной ошибке повтори запрос позже.

## 8. Тесты и проверка проекта

Из папки `backend`:

```powershell
php artisan test --compact
vendor\bin\pint --dirty --format agent
npm run build
```

Из папки `mobile`:

```powershell
dart format lib test
flutter test
flutter analyze
```

## 9. Публикация изменений на GitHub

Из корня репозитория:

```powershell
git status
git push origin master
```
