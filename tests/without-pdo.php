<?php

declare(strict_types=1);

use Yiisoft\Db\Constant\DataType;
use Yiisoft\Db\Expression\Value\Param;
use Yiisoft\Db\Schema\Column\BinaryColumn;

require \dirname(__DIR__) . '/vendor/autoload.php';

if (\extension_loaded('pdo')) {
    throw new RuntimeException('Run this test with PDO disabled.');
}

$value = (new BinaryColumn())->dbTypecast("\x00\xff");
if ($value != new Param("\x00\xff", DataType::LOB)) {
    throw new RuntimeException('Expected a binary LOB parameter.');
}
