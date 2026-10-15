<?php

namespace App\Filament\Resources\Devices\Pages;

use App\Filament\Resources\Devices\DeviceResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateDevice extends CreateRecord
{
    protected static string $resource = DeviceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['token_hash'] = hash('sha256', Str::random(40));

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var \App\Models\Device $device */
        $device = $this->record;
        $token = $device->issueToken();

        Notification::make()
            ->success()
            ->persistent()
            ->title('Soundbox berhasil didaftarkan')
            ->body("Token perangkat: {$token}\nAlamat: ".route('soundbox')."\nBuka alamat ini di HP atau tablet yang selalu menyala, tempel token, lalu tekan Tes suara.")
            ->send();
    }
}
