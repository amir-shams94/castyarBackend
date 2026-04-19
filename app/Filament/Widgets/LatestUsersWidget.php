<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestUsersWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'آخرین کاربران';

    public function table(Table $table): Table
    {
        return $table
            ->query(User::query()->latest()->limit(10))
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('name')->label('نام')->searchable(),
                TextColumn::make('phone')->label('موبایل')->searchable(),
                TextColumn::make('profile_type')->label('نوع پروفایل')->badge()->formatStateUsing(function ($state) {
                    $labels = [
                        'actor' => 'بازیگر',
                        'producer' => 'تهیه‌کننده',
                        'director' => 'کارگردان',
                        'writer' => 'نویسنده',
                        'educator' => 'مدرس',
                        'crew' => 'عامل فنی',
                        'screening_host' => 'اکران‌دهنده',
                        'venue_renter' => 'اجاره‌دهنده',
                        'composer' => 'آهنگساز',
                        'voice_artist' => 'گوینده',
                    ];
                    $arr = is_array($state) ? $state : ($state ? [$state] : []);
                    return implode(', ', array_map(fn ($s) => $labels[$s] ?? $s, $arr)) ?: '—';
                }),
                TextColumn::make('created_at')->label('تاریخ ثبت‌نام')->dateTime('Y/m/d H:i')->sortable(),
            ])
            ->actions([
                Action::make('edit')
                    ->label('ویرایش')
                    ->icon('heroicon-o-pencil')
                    ->url(fn (User $record) => UserResource::getUrl('edit', ['record' => $record])),
            ])
            ->paginated(false)
            ->striped();
    }
}
