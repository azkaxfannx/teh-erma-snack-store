<?php

namespace App\Filament\Resources\Consignments\Pages;

use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\Consignments\ConsignmentResource;
use App\Models\Consignment;
use App\Services\ConsignmentService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateConsignment extends CreateRecord
{
    protected static string $resource = ConsignmentResource::class;

    protected static bool $isTransactional = true;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $prefix = 'TJ-'.now()->format('ymd').'-';
        $last = Consignment::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('code');

        $seq = 1;
        if ($last && preg_match('/'.preg_quote($prefix, '/').'(\d+)/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        $data['code'] = $prefix.str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
        $data['status'] = 'open';
        $data['user_id'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        try {
            app(ConsignmentService::class)->send($this->record);
        } catch (InsufficientStockException|\InvalidArgumentException $e) {
            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            throw ValidationException::withMessages([
                'items' => $e->getMessage(),
            ]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return ConsignmentResource::getUrl('view', ['record' => $this->record]);
    }
}
