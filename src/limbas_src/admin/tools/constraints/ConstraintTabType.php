<?php

namespace Limbas\admin\tools\constraints;

use Limbas\admin\tools\constraints\constraints\ForeignKey;
use Limbas\admin\tools\constraints\constraints\Index;
use Limbas\admin\tools\constraints\constraints\IntegrityField;
use Limbas\admin\tools\constraints\constraints\PrimaryKey;
use Limbas\admin\tools\constraints\constraints\UniqueConstraint;

enum ConstraintTabType: string
{
    case INDICES = 'indices';
    case UNIQUE_CONSTRAINTS = 'unique_constraints';
    case FOREIGN_KEYS = 'foreign_keys';
    case PRIMARY_KEYS = 'primary_keys';
    case INTEGRITY_CHECK = 'integrity_check';


    private const basePath = __DIR__ . '/html/tabs/';

    public function displayName(): string
    {
        return match ($this) {
            self::INDICES => $GLOBALS['lang'][2723],
            self::UNIQUE_CONSTRAINTS => $GLOBALS['lang'][2724],
            self::FOREIGN_KEYS => $GLOBALS['lang'][2725],
            self::PRIMARY_KEYS => $GLOBALS['lang'][2729],
            self::INTEGRITY_CHECK => "Integrity Check",
        };
    }

    /**
     * @return class-string<Constraint>|''
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::INDICES => Index::class,
            self::UNIQUE_CONSTRAINTS => UniqueConstraint::class,
            self::FOREIGN_KEYS => ForeignKey::class,
            self::PRIMARY_KEYS => PrimaryKey::class,
            self::INTEGRITY_CHECK => IntegrityField::class,
        };
    }

    public function html(): string
    {
        ob_start();
        include $this->htmlPath();
        return ob_get_clean();
    }

    private function htmlPath(): string
    {
        return self::basePath . $this->value . '.php';
    }
}
