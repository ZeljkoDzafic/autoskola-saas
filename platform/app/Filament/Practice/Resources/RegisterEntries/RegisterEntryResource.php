<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\RegisterEntries;

use App\Filament\Practice\Resources\RegisterEntries\Pages\ListRegisterEntries;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Enrollment;
use App\Models\EnrollmentRegisterEntry;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Podaci za polja matične knjige po upisu (interna evidencija, ne službena knjiga). */
class RegisterEntryResource extends PracticeResource
{
    protected static ?string $model = EnrollmentRegisterEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected static ?string $slug = 'podaci-maticne-knjige';

    public static function getNavigationLabel(): string
    {
        return __('registers.entry.nav');
    }

    public static function getModelLabel(): string
    {
        return __('registers.entry.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('registers.entry.nav');
    }

    public static function form(Schema $schema): Schema
    {
        $text = fn (string $name, int $max) => TextInput::make($name)->label(__('registers.entry.'.$name))->maxLength($max);

        return $schema->columns(2)->components([
            static::tenantSelect('enrollment_id', Enrollment::class, 'id')->required()->unique(ignoreRecord: true),
            $text('father_name', 100),
            $text('birth_place', 120),
            $text('residence_address', 200),
            $text('medical_certificate_number', 60),
            $text('medical_certificate_issuer', 160),
            DatePicker::make('theory_certificate_date')->label(__('registers.entry.theory_certificate_date')),
            $text('theory_certificate_number', 60),
            DatePicker::make('first_aid_certificate_date')->label(__('registers.entry.first_aid_certificate_date')),
            $text('first_aid_certificate_number', 60),
            DatePicker::make('driving_certificate_date')->label(__('registers.entry.driving_certificate_date')),
            $text('driving_certificate_number', 60),
            Textarea::make('remark')->label(__('registers.entry.remark'))->maxLength(2000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('register_number')->label(__('registers.entry.register_number'))->sortable(),
            TextColumn::make('enrollment.student.full_name')->label(__('practice.fields.student_id')),
            TextColumn::make('father_name')->label(__('registers.entry.father_name')),
            TextColumn::make('medical_certificate_number')->label(__('registers.entry.medical_certificate_number')),
            TextColumn::make('theory_certificate_number')->label(__('registers.entry.theory_certificate_number')),
        ])->defaultSort('register_number');
    }

    public static function getPages(): array
    {
        return ['index' => ListRegisterEntries::route('/')];
    }
}
