<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorFactoryInterface;
use App\Contracts\Reports\ReportGeneratorInterface;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class LaravelReportFactory implements ReportGeneratorFactoryInterface
{
    public function __construct(
        private readonly Container $container,
        private array $generators = [] // type => class-string
    ) {}

    public function create(string $type): ReportGeneratorInterface
    {
        if (!isset($this->generators[$type])) {
            throw new InvalidArgumentException("Unknown report type: {$type}. Available types: " . implode(', ', array_keys($this->generators)));
        }

        $class = $this->generators[$type];
        if (!class_exists($class)) {
            throw new InvalidArgumentException("Report generator class not found: {$class}");
        }

        $instance = $this->container->make($class);
        if (!$instance instanceof ReportGeneratorInterface) {
            throw new InvalidArgumentException("Report generator must implement ReportGeneratorInterface");
        }
        return $instance;
    }

    public function register(string $type, string $generatorClass): void
    {
        if (!class_exists($generatorClass)) {
            throw new InvalidArgumentException("Generator class not found: {$generatorClass}");
        }
        if (!is_subclass_of($generatorClass, ReportGeneratorInterface::class)) {
            throw new InvalidArgumentException("Generator class must implement ReportGeneratorInterface");
        }
        $this->generators[$type] = $generatorClass;
    }

    public function unregister(string $type): void
    {
        unset($this->generators[$type]);
    }

    public function isRegistered(string $type): bool
    {
        return isset($this->generators[$type]);
    }

    public function getGeneratorClass(string $type): ?string
    {
        return $this->generators[$type] ?? null;
    }

    public function loadFromConfig(array $config): void
    {
        foreach ($config as $type => $class) {
            if (is_string($class)) {
                $this->register($type, $class);
            }
        }
    }

    public function getAvailableTypes(): array
    {
        return array_keys($this->generators);
    }

    public function getReportsInfo(): array
    {
        $reports = [];
        foreach ($this->generators as $type => $class) {
            try {
                /** @var ReportGeneratorInterface $gen */
                $gen = $this->container->make($class);
                $reports[$type] = [
                    'name' => $gen->getName(),
                    'description' => $gen->getDescription(),
                    'parameters' => $gen->getRequiredParameters(),
                    'class' => $class,
                ];
            } catch (\Throwable $e) {
                $reports[$type] = [
                    'name' => 'خطأ في التحميل',
                    'description' => 'فشل في تحميل معلومات التقرير: ' . $e->getMessage(),
                    'parameters' => [],
                    'class' => $class,
                    'error' => $e->getMessage(),
                ];
            }
        }
        return $reports;
    }

    public function getStats(): array
    {
        $total = count($this->generators);
        $working = 0;
        $errors = [];
        foreach ($this->generators as $type => $class) {
            try {
                if (class_exists($class)) {
                    $gen = $this->container->make($class);
                    if ($gen instanceof ReportGeneratorInterface) {
                        $working++;
                    } else {
                        $errors[] = "$type: Does not implement ReportGeneratorInterface";
                    }
                } else {
                    $errors[] = "$type: Class $class not found";
                }
            } catch (\Throwable $e) {
                $errors[] = "$type: " . $e->getMessage();
            }
        }
        return [
            'total_registered' => $total,
            'working' => $working,
            'errors' => $errors,
            'error_count' => count($errors),
        ];
    }
}