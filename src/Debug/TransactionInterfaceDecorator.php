<?php

declare(strict_types=1);

namespace Yiisoft\Db\Debug;

use Yiisoft\Db\Transaction\TransactionInterface;

use function func_get_args;

final class TransactionInterfaceDecorator implements TransactionInterface
{
    public function __construct(
        private TransactionInterface $decorated,
        private DatabaseCollector $collector,
    ) {}

    public function begin(?string $isolationLevel = null): void
    {
        /** @var array{function: string, file: string, line: int} $callStack */
        [$callStack] = debug_backtrace();

        $this->collector->collectTransactionStart($isolationLevel, $callStack['file'] . ':' . $callStack['line']);

        $this->decorated->begin($isolationLevel);
    }

    public function commit(): void
    {
        /** @var array{function: string, file: string, line: int} $callStack */
        [$callStack] = debug_backtrace();

        $this->decorated->commit();

        $this->collector->collectTransactionCommit($callStack['file'] . ':' . $callStack['line']);
    }

    public function getLevel(): int
    {
        return $this->decorated->getLevel();
    }

    public function isActive(): bool
    {
        return $this->decorated->isActive();
    }

    public function rollBack(): void
    {
        /** @var array{function: string, file: string, line: int} $callStack */
        [$callStack] = debug_backtrace();

        $this->decorated->rollBack();

        $this->collector->collectTransactionRollback($callStack['file'] . ':' . $callStack['line']);
    }

    public function setIsolationLevel(string $level): void
    {
        $this->decorated->{__FUNCTION__}(...func_get_args()); // @phpstan-ignore argument.type
    }

    public function createSavepoint(string $name): void
    {
        $this->decorated->{__FUNCTION__}(...func_get_args()); // @phpstan-ignore argument.type
    }

    public function rollBackSavepoint(string $name): void
    {
        $this->decorated->{__FUNCTION__}(...func_get_args()); // @phpstan-ignore argument.type
    }

    public function releaseSavepoint(string $name): void
    {
        $this->decorated->{__FUNCTION__}(...func_get_args()); // @phpstan-ignore argument.type
    }
}
