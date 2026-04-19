<?php

namespace App\Filament\Resources\SidebarBlockResource\Pages;

use App\Filament\Resources\SidebarBlockResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSidebarBlock extends EditRecord
{
    protected static string $resource = SidebarBlockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
