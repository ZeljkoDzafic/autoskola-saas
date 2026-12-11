<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Questions\Pages;

use App\Domain\Training\QuestionImporter;
use App\Domain\Training\QuestionPublication;
use App\Filament\Practice\Resources\Questions\QuestionResource;
use App\Models\QuestionBank;
use App\Models\QuestionImportBatch;
use App\Support\Tenancy\TenantContext;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Livewire\Component as Livewire;

final class ListQuestions extends ListRecords
{
    protected static string $resource = QuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importCsv')->label(__('questionbank.import.action'))->color('gray')
                ->modalDescription(__('questionbank.import.help'))
                ->schema([
                    Select::make('bank')->label(__('training.bank'))->required()
                        ->options(fn (): array => QuestionBank::query()->where('organization_id', app(TenantContext::class)->id())->where('source_type', '!=', 'unspecified')->orderBy('name')->pluck('name', 'id')->all()),
                    TextInput::make('label')->label(__('questionbank.import.label'))->maxLength(120),
                    FileUpload::make('file')->label(__('questionbank.import.file'))->required()->disk('local')->directory('question-imports')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/json'])->maxSize(1024),
                ])
                ->action(function (array $data, QuestionImporter $importer): void {
                    $bank = QuestionBank::query()->where('organization_id', app(TenantContext::class)->id())->whereKey($data['bank'])->firstOrFail();
                    $path = is_string($data['file']) ? $data['file'] : '';
                    $csv = Storage::disk('local')->get($path) ?? '';
                    Storage::disk('local')->delete($path);
                    $label = is_string($data['label'] ?? null) ? $data['label'] : null;
                    $result = str_starts_with(ltrim($csv), '{') ? $importer->importJson($bank, $csv, $label) : $importer->import($bank, $csv, $label);

                    if ($result['errors'] === []) {
                        Notification::make()->success()->title(__('questionbank.import.done', ['count' => $result['imported']]))->send();

                        return;
                    }
                    $lines = collect($result['errors'])->take(10)->map(fn (array $e): string => __('questionbank.import.line', ['line' => $e['line']]).': '.__('questionbank.import.errors.'.$e['key']))->implode("\n");
                    Notification::make()->danger()->title(__('questionbank.import.failed'))->body($lines)->send();
                }),
            Action::make('exportBank')->label(__('questionbank.export.action'))->color('gray')
                ->schema([
                    Select::make('bank')->label(__('training.bank'))->required()
                        ->options(fn (): array => QuestionBank::query()->where('organization_id', app(TenantContext::class)->id())->orderBy('name')->pluck('name', 'id')->all()),
                    Select::make('format')->label(__('questionbank.export.format'))->required()->default('csv')->options(['csv' => 'CSV', 'json' => 'JSON']),
                ])
                ->action(function (array $data, Livewire $livewire): void {
                    $livewire->redirect(route('practice.question-banks.export', ['bank' => $data['bank'], 'format' => $data['format']]));
                }),
            Action::make('takedownBatch')->label(__('questionbank.takedown.batch'))->color('danger')->requiresConfirmation()
                ->schema([
                    Select::make('batch')->label(__('questionbank.takedown.batch_select'))->required()
                        ->options(fn (): array => QuestionImportBatch::query()->where('organization_id', app(TenantContext::class)->id())->orderByDesc('created_at')->limit(50)->get()
                            ->mapWithKeys(fn (QuestionImportBatch $b): array => [$b->id => $b->label.' ('.$b->rows_imported.')'])->all()),
                    Select::make('direction')->label(__('questionbank.takedown.direction'))->required()->default('down')
                        ->options(['down' => __('questionbank.takedown.action'), 'up' => __('questionbank.takedown.restore').' / '.__('questionbank.review.approve_batch')]),
                ])
                ->action(function (array $data, QuestionPublication $publication): void {
                    $batch = QuestionImportBatch::query()->where('organization_id', app(TenantContext::class)->id())->whereKey($data['batch'])->firstOrFail();
                    $count = $data['direction'] === 'up' ? $publication->republishBatch($batch) : $publication->unpublishBatch($batch);
                    Notification::make()->success()->title(__('questionbank.takedown.done', ['count' => $count]))->send();
                }),
            ...parent::getHeaderActions(),
        ];
    }
}
