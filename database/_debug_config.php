<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

printf("env      = %s\n", var_export(app_config('app.env'), true));
printf("debug    = %s\n", var_export(app_config('app.debug'), true));
printf("url      = %s\n", var_export(app_config('app.url'), true));
printf("GLOBALS config exists = %s\n", var_export(isset($GLOBALS['config']), true));
printf("display_errors = %s\n", var_export(ini_get('display_errors'), true));
printf("error_reporting = %d\n", error_reporting());
printf("shop_setting defined = %s\n", var_export(function_exists('shop_setting'), true));
printf("db ping = %s\n", var_export((bool) db()->query('SELECT 1')->fetchColumn(), true));