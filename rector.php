<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector;
use Rector\Php80\Rector\Class_\StringableForToStringRector;
use Rector\Php80\Rector\Ternary\GetDebugTypeRector;
use Yiisoft\CodeStyle\Rector\SetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/config',
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withPhpSets(php81: true)
    ->withSets([
        SetList::YII_CORE,
    ])
    ->withSkip([
        ClassPropertyAssignToConstructorPromotionRector::class => [
            __DIR__ . '/src/Schema/Data/StringableStream.php',
        ],
        StringableForToStringRector::class => [
            __DIR__ . '/src/Schema/Data/StringableStream.php',
        ],
        GetDebugTypeRector::class => [
            __DIR__ . '/tests/Common/CommonColumnTest.php',
            __DIR__ . '/tests/Db/Schema/Column/ColumnTest.php',
        ],
    ]);
