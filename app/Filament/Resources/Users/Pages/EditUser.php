<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->visible(fn (User $record): bool => UserResource::canDelete($record)),
        ];
    }

    protected function beforeSave(): void
    {
        $currentUser = auth()->user();
        /** @var User $record */
        $record = $this->record;

        if ($currentUser !== null && $currentUser->is($record)) {
            $this->data['role'] = $record->role->value;
            $this->data['is_active'] = $record->is_active;
        }

        if ($record->role === \App\Enums\UserRole::Owner && $record->is_active) {
            $activeOwnerCount = User::query()
                ->where('role', \App\Enums\UserRole::Owner)
                ->where('is_active', true)
                ->count();

            if ($activeOwnerCount <= 1) {
                $this->data['role'] = \App\Enums\UserRole::Owner->value;
                $this->data['is_active'] = true;
            }
        }
    }
}
