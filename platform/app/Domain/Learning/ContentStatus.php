<?php

declare(strict_types=1);

namespace App\Domain\Learning;

/** Status sadrzaja ucenja: nacrt -> ceka strucni pregled -> strucno pregledano -> objavljeno (+ arhivirano). Polaznici vide samo 'published'. */
enum ContentStatus: string
{
    case Draft = 'draft';
    case AwaitingReview = 'awaiting_review';
    case Reviewed = 'reviewed';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return (string) __('learning.status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray', self::AwaitingReview => 'warning', self::Reviewed => 'info', self::Published => 'success', self::Archived => 'gray',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
