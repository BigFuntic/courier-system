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
- `presentation` — локальные материалы презентации, исключены из Git.

Используются бесплатные OpenStreetMap, Nominatim и публичный демонстрационный сервер OSRM. Для карт, адресов и маршрутов нужен интернет.

## 1. Требования

- PHP 8.4 или новее и Composer;
- PostgreSQL с настроенной базой данных;
- Node.js и npm;
- Flutter SDK;
- Android SDK;
- Android-эмулятор или телефон с поддержкой ADB.

Команды ниже рассчитаны на Windows и PowerShell. На текущем компьютере Android SDK находится в `C:\src\android-sdk`, а эмулятор называется `courier_api36`.

Проверка инструментов:

```powershell
php -v
composer --version
node --version
npm --version
flutter doctor
adb --version
```

## 2. Подготовка backend после клонирования

Перейди в папку backend:

```powershell
cd C:\Documents\MyKimi\Practice\courier-system\backend
composer install
copy .env.example .env
```

Открой `.env` и укажи параметры своей базы PostgreSQL. Затем выполни:

```powershell
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
npm run build
```

Команда `db:seed` создаёт тестовых пользователей и заказы. Для существующей заполненной базы повторно запускать её не нужно.

## 3. Запуск Laravel

Обычно сервер запускается так:

```powershell
cd C:\Documents\MyKimi\Practice\courier-system\backend
php artisan serve --host=0.0.0.0 --port=8000
```

### Если в пути к проекту есть кириллица

Если обычная команда не запускает сервер из-за кириллических символов в пути, используй PHP из Herd:

```powershell
cd C:\Documents\MyKimi\Practice\courier-system\backend
& "$env:USERPROFILE\.config\herd\bin\php85\php.exe" artisan serve --host=0.0.0.0 --port=8000
```

Не закрывай терминал во время работы приложения.

Веб-панель на компьютере:

```text
http://127.0.0.1:8000
```

Диспетчер:

```text
Почта: dispatcher@courier.test
Пароль: password
```

## 4. Запуск приложения на эмуляторе

### Запусти эмулятор

Открой второй терминал:

```powershell
$env:ANDROID_HOME = 'C:\src\android-sdk'
$env:ANDROID_SDK_ROOT = 'C:\src\android-sdk'
$env:Path = 'C:\src\android-sdk\platform-tools;C:\src\android-sdk\emulator;' + $env:Path
emulator -avd courier_api36 -no-snapshot -no-snapshot-save -gpu swiftshader
```

Дождись полной загрузки Android и проверь устройство:

```powershell
adb devices
```

Эмулятор обычно называется `emulator-5554`.

### Запусти Flutter

Открой третий терминал:

```powershell
cd C:\Documents\MyKimi\Practice\courier-system\mobile
flutter pub get
flutter run -d emulator-5554 --debug
```

Для эмулятора API по умолчанию доступен по адресу:

```text
http://10.0.2.2:8000
```

Курьер для входа:

```text
Почта: courier1@courier.test
Пароль: password
```

При первом запуске разреши доступ к геопозиции «При использовании приложения».

### Как задать координаты эмулятора

Используй **Extended controls → Location** в эмуляторе или команду:

```powershell
adb -s emulator-5554 emu geo fix 37.6156 55.7522
```

Сначала указывается долгота, затем широта. После изменения нажми «Обновить» возле статуса геопозиции или подожди автоматического обновления.

## 5. Запуск на Android-телефоне через USB

### Подготовь телефон

1. Открой «Настройки → О телефоне».
2. Несколько раз нажми «Номер сборки» для включения режима разработчика.
3. В параметрах разработчика включи «Отладка по USB».
4. Подключи телефон кабелем и подтверди запрос «Разрешить отладку?».
5. Проверь подключение:

```powershell
adb devices
```

Статус должен быть `device`, а не `unauthorized` или `offline`.

### Узнай IP компьютера

```powershell
ipconfig
```

Нужен IPv4-адрес Wi-Fi адаптера. Например, на текущем компьютере это `192.168.3.38`, но после переподключения к сети адрес может измениться.

Телефон и компьютер должны быть подключены к одной Wi-Fi сети. Laravel должен быть запущен с `--host=0.0.0.0`.

Проверь с телефона адрес в браузере:

```text
http://192.168.3.38:8000
```

Если Windows покажет запрос брандмауэра, разреши PHP доступ в частной сети.

### Вариант A: запуск напрямую через Flutter

Найди идентификатор телефона в `adb devices` и подставь его вместо `ID_ТЕЛЕФОНА`. Замени IP на актуальный:

```powershell
cd C:\Documents\MyKimi\Practice\courier-system\mobile
flutter run -d ID_ТЕЛЕФОНА --debug --dart-define=API_BASE_URL=http://192.168.3.38:8000
```

### Вариант B: собрать и установить APK

```powershell
cd C:\Documents\MyKimi\Practice\courier-system\mobile
flutter build apk --debug --dart-define=API_BASE_URL=http://192.168.3.38:8000
```

APK появится здесь:

```text
C:\Documents\MyKimi\Practice\courier-system\mobile\build\app\outputs\flutter-apk\app-debug.apk
```

Установи его через ADB:

```powershell
adb -s ID_ТЕЛЕФОНА install -r build\app\outputs\flutter-apk\app-debug.apk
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
- IP компьютера не изменился;
- телефон и компьютер находятся в одной сети;
- в брандмауэре Windows разрешён PHP в частной сети;
- в роутере не включена изоляция клиентов Wi-Fi.

### Эмулятор не подключается к API

```powershell
adb -s emulator-5554 shell toybox nc -z -w 3 10.0.2.2 8000
```

Если подключения нет, перезапусти Laravel и проверь, что порт `8000` свободен. При проблемах с сетью эмулятора закрой его и запусти заново с `-no-snapshot -no-snapshot-save`.

### Геопозиция не определяется

- Включи GPS на устройстве.
- Разреши приложению доступ к геопозиции в настройках Android.
- На эмуляторе задай координаты через `adb emu geo fix` или Extended controls.
- Нажми «Обновить» на экране заказов.

### OSRM не строит маршрут из-за сертификата PHP

На текущем компьютере в `php.ini` уже настроены пути:

```ini
curl.cainfo = "D:/Git/mingw64/etc/ssl/certs/ca-bundle.crt"
openssl.cafile = "D:/Git/mingw64/etc/ssl/certs/ca-bundle.crt"
```

На другом компьютере укажи путь к актуальному CA bundle своей установки Git или другого доверенного набора корневых сертификатов. Не отключай проверку SSL.

Публичный OSRM не требует оплаты и API-ключа, но не гарантирует постоянную доступность. При временной ошибке повтори запрос позже.

## 8. Тесты и проверка проекта

Backend:

```powershell
cd C:\Documents\MyKimi\Practice\courier-system\backend
php artisan test --compact
vendor\bin\pint --dirty --format agent
npm run build
```

Flutter:

```powershell
cd C:\Documents\MyKimi\Practice\courier-system\mobile
dart format lib test
flutter test
flutter analyze
```

## 9. Публикация изменений на GitHub

Из папки проекта:

```powershell
cd C:\Documents\MyKimi\Practice\courier-system
git status
git push origin master
```
