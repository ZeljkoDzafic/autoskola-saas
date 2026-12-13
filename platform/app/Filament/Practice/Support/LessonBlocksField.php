<?php

declare(strict_types=1);

namespace App\Filament\Practice\Support;

use App\Domain\Learning\LessonBlocks;
use App\Domain\Learning\LessonGraphics;
use App\Support\SafeSvg;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Builder blokova teme: tekst, slika (vlastiti SVG ili PNG), znak i shema iz biblioteke, okvir "zapamti" i bilješka za pregled. */
final class LessonBlocksField
{
    public static function make(string $name = 'blocks'): Builder
    {
        return Builder::make($name)->label(__('learning.fields.blocks'))->collapsible()->collapsed(false)->blockNumbers(false)->addActionLabel(__('learning.block.add'))
            ->blocks([
                Block::make('heading')->label(__('learning.block.heading'))->icon('heroicon-o-bars-3-bottom-left')->schema([
                    TextInput::make('text')->label(__('learning.block.heading'))->required()->maxLength(200),
                ]),
                Block::make('text')->label(__('learning.block.text'))->icon('heroicon-o-document-text')->schema([
                    Textarea::make('body')->label(__('learning.block.text'))->required()->rows(5)->maxLength(6000)->helperText(__('learning.block.text_hint')),
                ]),
                Block::make('list')->label(__('learning.block.list'))->icon('heroicon-o-list-bullet')->schema([
                    Textarea::make('items')->label(__('learning.block.list'))->required()->rows(4)->maxLength(3000)->helperText(__('learning.block.list_hint')),
                ]),
                Block::make('image')->label(__('learning.block.image'))->icon('heroicon-o-photo')->schema([
                    Textarea::make('svg')->label(__('learning.block.svg'))->rows(4)->maxLength(200000)->helperText(__('learning.block.svg_hint'))
                        ->rules([fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                            if (is_string($value) && trim($value) !== '' && ! SafeSvg::isSafe($value)) {
                                $fail((string) __('learning.block.svg_unsafe', ['reasons' => implode(', ', SafeSvg::problems($value))]));
                            }
                        }]),
                    FileUpload::make('src')->label(__('learning.block.png'))->disk('public')->directory('learning')->acceptedFileTypes(['image/png'])->maxSize(1024)->visibility('public'),
                    TextInput::make('alt')->label(__('learning.block.alt'))->required()->maxLength(300),
                    TextInput::make('caption')->label(__('learning.block.caption'))->maxLength(300),
                ]),
                Block::make('sign')->label(__('learning.block.sign'))->icon('heroicon-o-exclamation-triangle')->schema([
                    Select::make('key')->label(__('learning.block.sign'))->options(fn (): array => LessonGraphics::options(false))->required(),
                    TextInput::make('caption')->label(__('learning.block.caption'))->maxLength(300),
                ]),
                Block::make('scheme')->label(__('learning.block.scheme'))->icon('heroicon-o-map')->schema([
                    Select::make('key')->label(__('learning.block.scheme'))->options(fn (): array => LessonGraphics::options(true))->required(),
                    TextInput::make('caption')->label(__('learning.block.caption'))->maxLength(300),
                    Textarea::make('legend')->label(__('learning.block.legend'))->rows(2)->maxLength(1000),
                ]),
                Block::make('remember')->label(__('learning.block.remember'))->icon('heroicon-o-light-bulb')->schema([
                    Textarea::make('body')->label(__('learning.block.remember'))->required()->rows(2)->maxLength(1000),
                ]),
                Block::make('verify')->label(__('learning.block.verify'))->icon('heroicon-o-shield-exclamation')->schema([
                    Textarea::make('note')->label(__('learning.block.verify_note'))->required()->rows(2)->maxLength(2000)->helperText(__('learning.block.verify_hint', ['marker' => LessonBlocks::MARKER.']'])),
                ]),
            ]);
    }
}
