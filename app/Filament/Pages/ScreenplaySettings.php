<?php

namespace App\Filament\Pages;

use App\Models\ScreenplaySetting;
use Filament\Forms\Form;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;

class ScreenplaySettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';
    protected static ?string $navigationLabel = 'تنظیمات فیلمنامه';
    protected static ?string $title = 'تنظیمات ماژول فیلمنامه';
    protected static ?string $navigationGroup = 'فیلمنامه';
    protected static ?int $navigationSort = 0;
    protected static string $view = 'filament.pages.screenplay-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'public_pages_count' => (string) ScreenplaySetting::get(ScreenplaySetting::KEY_PUBLIC_PAGES, 10),
            'vip_pages_count' => (string) ScreenplaySetting::get(ScreenplaySetting::KEY_VIP_PAGES, 30),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('سطح دسترسی پیش‌فرض')->schema([
                    TextInput::make('public_pages_count')
                        ->label('تعداد صفحات سطح عمومی')
                        ->helperText('تعداد صفحات اولی که برای همه کاربران نمایش داده می‌شود.')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(100)
                        ->required(),
                    TextInput::make('vip_pages_count')
                        ->label('تعداد صفحات سطح اعضای ویژه')
                        ->helperText('تعداد صفحات اولی که برای اعضای ویژه (اشتراک‌دار) نمایش داده می‌شود.')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(200)
                        ->required(),
                ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        ScreenplaySetting::set(ScreenplaySetting::KEY_PUBLIC_PAGES, (int) ($data['public_pages_count'] ?? 10));
        ScreenplaySetting::set(ScreenplaySetting::KEY_VIP_PAGES, (int) ($data['vip_pages_count'] ?? 30));
        Notification::make()->title('تنظیمات فیلمنامه ذخیره شد.')->success()->send();
    }
}
