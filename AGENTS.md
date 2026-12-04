# Triangle Engine: инструкции для работы

## Область и контракты

Библиотека `triangle/engine` предоставляет runtime-слой Triangle поверх Localzet Server. Код находится в `src/`, тесты — в `tests/`. Сохраняй публичные namespace, типы и сигнатуры; адаптеры и lifecycle Server не подменяй логикой Engine без подтверждения текущей реализации.

`composer.json` требует PHP `^8.1`, `ext-intl`, `ext-json`, `localzet/server ^7.1`, Monolog 3, PSR Container 1 или 2 и Symfony Cache/Translation `~6.4`. README фиксирует несовместимость опубликованного Engine 8 с текущей веткой разработки для Server 7.1; проверяй оба реальных constraint перед изменением интеграции.

## Проверки

```sh
composer test
```

Скрипт запускает PHPUnit из `tests/phpunit.xml`. CI также выполняет `composer validate --no-check-publish --no-interaction`, проверку синтаксиса PHP вне `vendor/` и `composer audit --abandoned=report`; матрица PHP — 8.1–8.5. Команды CI не означают, что они уже выполнены локально.

Перед изменением поведения проверь вызывающие места и связанные unit/integration тесты. Интеграционный тест использует loopback HTTP через Server 7; он не заменяет проверки приложения и эксплуатации.
