# Настройка проекта SocialNet

### 1. Установить docker & docker compose

https://docs.docker.com/engine/install/ubuntu/

https://docs.docker.com/engine/install/linux-postinstall/

### 2. Установить AWS
    
Документация по установке:

https://yandex.cloud/ru/docs/storage/quickstart/quickstart-aws-cli

https://docs.aws.amazon.com/cli/latest/userguide/getting-started-install.html

```
$ curl "https://awscli.amazonaws.com/awscli-exe-linux-x86_64.zip" -o "awscliv2.zip"
unzip awscliv2.zip
sudo ./aws/install
```

### 3. Склонировать проект

### 4. Сборка контейнеров

Создать файл `.env.local`, скопировав его из `.env.local.dist`

`make b`

### 5. Запустить проект и проверить структуру контейнеров 
`make up`
`docker compose ps`

Docker контейнеры которые должны развернуться:

```
socialnet_nginx
socialnet_php_fpm
socialnet_php_cli
socialnet_percona
socialnet_keydb 
socialnet_cron
socialnet_swagger
```

### 6. Установка пакетов композера

Войти в контейнер и запустить установку пакетов

`make sh`
`composer install`

### 7. Настройка хостов
Нужно в файл `/etc/hosts` добавить:

`127.0.0.1 api.socialnet.local`
`127.0.0.1 api.socialnet.local.test`

и проверить их работу подтвердив в браузере сертификат через "Дополнительно" -> "Все равно открыть"

### 8. Скачать и залить дамп БД socialnet_dev

Для этого выполнить команду:

    make load-db

либо залить через diff  миграцию

### 9. Проверяем доступ к проекту из браузера

https://api.socialnet.local/
https://api.socialnet.local/api/ping

### 10. Настройка xDebug

Настраиваем по этой инструкции https://wiki.yandex.ru/homepage/wiki/
либо по локальным инструкциям

### 11. Документация в Swagger

https://localhost:8757/
https://api.socialnet.local:8757/
https://apimytest.ru:8757/

### 11.1 Unit тесты
Создать базу данных `socialnet_dev_test`

Создать фикстуры для этой базы данных, чтобы создавалась структура таблиц

Запуск тестов:
`make test`

Запуск тестов классический в контейнере:
`bin/phpunit`

Запуск тестов через скрипт команду композера:

    `composer test` - запуск тестов с выводом ошибок
    `composer test:short` - запуск тестов классический
    `composer test:full` - запуск тестов развернутый с выводом ошибок

### 12. Команды оболочки (полный перечень команд смотри в Makefile)

#### Запустить проект
`make up`

#### Остановить контейнеры
`make down`

#### Войти в контейнер php
`make sh`

#### Войти в контейнер php под пользователем root
`make shr`

#### Войти в контейнер nginx
`make sh-n`

#### Очистить кэш Docker (при необходимости делать перед ребилдом)
`make ccd`

#### Собрать проект (с кэшом)
`make build` или `make b`

#### Собрать проект с удалением кэша
`make build-nc` или `make bnc`

#### Показать логи
`make logs`

#### перегенерировать swagger-файл документации 
`make swagger-doc`












