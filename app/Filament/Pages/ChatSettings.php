<?php

namespace App\Filament\Pages;

use App\Models\ChatSetting;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TagsInput;
use Filament\Notifications\Notification;

class ChatSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'تنظیمات چت';
    protected static ?string $title = 'تنظیمات چت داخلی';
    protected static ?string $navigationGroup = 'سیستم چت داخلی';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.chat-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'max_file_size_mb' => (string) ChatSetting::get(ChatSetting::KEY_MAX_FILE_SIZE_MB, 20),
            'new_user_daily_message_limit' => (string) ChatSetting::get(ChatSetting::KEY_NEW_USER_DAILY_MESSAGE_LIMIT, 50),
            'new_user_days' => (string) ChatSetting::get(ChatSetting::KEY_NEW_USER_DAYS, 30),
            'ban_keywords' => ChatSetting::get(ChatSetting::KEY_BAN_KEYWORDS, []),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('محدودیت‌ها و امنیت')->schema([
                    TextInput::make('max_file_size_mb')
                        ->label('حداکثر حجم فایل (مگابایت)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(100)
                        ->required(),
                    TextInput::make('new_user_daily_message_limit')
                        ->label('محدودیت پیام روزانه برای کاربران جدید')
                        ->numeric()
                        ->minValue(1)
                        ->helperText('کاربران جدید = ثبت‌نام شده در N روز اخیر'),
                    TextInput::make('new_user_days')
                        ->label('تعریف کاربر جدید (تعداد روز)')
                        ->numeric()
                        ->minValue(1),
                    TagsInput::make('ban_keywords')
                        ->label('کلمات کلیدی ممنوع (بن خودکار)')
                        ->helperText('پیام‌های حاوی این کلمات ارسال نمی‌شوند.'),
                ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        ChatSetting::set(ChatSetting::KEY_MAX_FILE_SIZE_MB, (int) ($data['max_file_size_mb'] ?? 20));
        ChatSetting::set(ChatSetting::KEY_NEW_USER_DAILY_MESSAGE_LIMIT, (int) ($data['new_user_daily_message_limit'] ?? 50));
        ChatSetting::set(ChatSetting::KEY_NEW_USER_DAYS, (int) ($data['new_user_days'] ?? 30));
        ChatSetting::set(ChatSetting::KEY_BAN_KEYWORDS, $data['ban_keywords'] ?? []);
        Notification::make()->title('تنظیمات چت ذخیره شد.')->success()->send();
    }
}
