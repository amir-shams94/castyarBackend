<?php

namespace App\Filament\Resources\ReportedMessageResource\Pages;

use App\Filament\Resources\ReportedMessageResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewReportedMessage extends ViewRecord
{
    protected static string $resource = ReportedMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
