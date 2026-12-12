<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Students;

use App\Domain\Guardians\GuardianAccess;
use App\Domain\Guardians\GuardianAccessRejected;
use App\Filament\Practice\Resources\Students\Pages\ListStudents;
use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Http\Middleware\SetUiLocale;
use App\Models\GuardianLink;
use App\Models\Student;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class StudentResource extends PracticeResource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.student.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.student.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.student.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('first_name')->label(__('practice.fields.first_name'))->required()->maxLength(255),
            TextInput::make('last_name')->label(__('practice.fields.last_name'))->required()->maxLength(255),
            TextInput::make('email')->label(__('practice.fields.email'))->email()->maxLength(255),
            TextInput::make('phone')->label(__('practice.fields.phone'))->tel()->maxLength(50),
            DatePicker::make('date_of_birth')->label(__('practice.fields.date_of_birth'))->beforeOrEqual('today'),
            static::choice('locale', SetUiLocale::SUPPORTED)->required()->default(SetUiLocale::DEFAULT),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('first_name')->label(__('practice.fields.first_name')),
            TextColumn::make('last_name')->label(__('practice.fields.last_name')),
        ])->recordActions([
            EditAction::make()->button(),
            Action::make('guardianAccess')->label(__('guardian.staff.invite'))->color('gray')
                ->visible(fn (Student $record): bool => GuardianAccess::isMinor($record) && Gate::allows('update', $record))
                ->modalDescription(__('guardian.staff.legal'))
                ->schema([
                    TextInput::make('name')->label(__('guardian.staff.name'))->required()->maxLength(120),
                    TextInput::make('email')->label(__('practice.fields.email'))->email()->maxLength(255),
                    Select::make('relationship')->label(__('guardian.staff.relationship'))->required()->default('parent')
                        ->options(['parent' => __('guardian.staff.parent'), 'legal_guardian' => __('guardian.staff.legal_guardian')]),
                    Select::make('basis')->label(__('guardian.staff.basis'))->required()->default('written_on_file')
                        ->options(['written_on_file' => __('guardian.staff.written_on_file'), 'in_person' => __('guardian.staff.in_person')]),
                    Checkbox::make('notify_deadlines')->label(__('guardian.staff.notify_deadlines'))->helperText(__('guardian.staff.notify_deadlines_hint')),
                    Checkbox::make('consent')->label(__('guardian.staff.consent'))->accepted(),
                ])
                ->action(function (Student $record, array $data, GuardianAccess $access): void {
                    try {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User, 403);
                        $token = $access->issue($record, is_string($data['name']) ? $data['name'] : '', is_string($data['relationship']) ? $data['relationship'] : '', is_string($data['basis']) ? $data['basis'] : '', is_string($data['email'] ?? null) ? $data['email'] : null, $actor, notifyDeadlines: (bool) ($data['notify_deadlines'] ?? false));
                    } catch (GuardianAccessRejected $e) {
                        Notification::make()->danger()->title(__('guardian.staff.rejected.'.$e->reason))->send();

                        return;
                    }
                    Notification::make()->success()->persistent()->title(__('guardian.staff.created'))->body(route('guardian.view', ['token' => $token]))->send();
                }),
            Action::make('guardianRevoke')->label(__('guardian.staff.revoke'))->color('gray')->requiresConfirmation()
                ->visible(fn (Student $record): bool => Gate::allows('update', $record) && GuardianLink::query()->where('organization_id', $record->organization_id)->where('student_id', $record->id)->whereNull('revoked_at')->exists())
                ->action(function (Student $record, GuardianAccess $access): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User, 403);
                    $access->revokeAll($record, $actor);
                    Notification::make()->success()->title(__('guardian.staff.revoked'))->send();
                }),
        ], position: RecordActionsPosition::BeforeColumns);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
        ];
    }
}
