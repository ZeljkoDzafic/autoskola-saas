<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Questions\Pages;

use App\Domain\Training\QuestionImporter;
use App\Filament\Practice\Resources\Questions\QuestionResource;
use App\Models\QuestionBank;
use App\Support\Tenancy\TenantContext;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;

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
                    FileUpload::make('file')->label(__('questionbank.import.file'))->required()->disk('local')->directory('question-imports')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])->maxSize(1024),
                ])
                ->action(function (array $data, QuestionImporter $importer): void {
                    $bank = QuestionBank::query()->where('organization_id', app(TenantContext::class)->id())->whereKey($data['bank'])->firstOrFail();
                    $path = is_string($data['file']) ? $data['file'] : '';
                    $csv = Storage::disk('local')->get($path) ?? '';
                    Storage::disk('local')->delete($path);
                    $result = $importer->import($bank, $csv);

                    if ($result['errors'] === []) {
                        Notification::make()->success()->title(__('questionbank.import.done', ['count' => $result['imported']]))->send();

                        return;
                    }
                    $lines = collect($result['errors'])->take(10)->map(fn (array $e): string => __('questionbank.import.line', ['line' => $e['line']]).': '.__('questionbank.import.errors.'.$e['key']))->implode("\n");
                    Notification::make()->danger()->title(__('questionbank.import.failed'))->body($lines)->send();
                }),
            ...parent::getHeaderActions(),
        ];
    }
}
