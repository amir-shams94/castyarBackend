<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SidebarBlockResource\Pages;
use App\Models\SidebarBlock;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SidebarBlockResource extends Resource
{
    protected static ?string $model = SidebarBlock::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'بلوک‌های سایدبار';

    protected static ?string $modelLabel = 'بلوک سایدبار';

    protected static ?string $pluralModelLabel = 'بلوک‌های سایدبار';

    protected static ?string $navigationGroup = 'مدیریت محتوا';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('بلوک سایدبار (مثلا صفحه پروفایل crew)')->schema([
                    TextInput::make('title')->label('عنوان بلوک')->maxLength(255)->nullable(),
                    Select::make('type')
                        ->label('نوع')
                        ->options([
                            'articles' => 'آخرین مقالات',
                            'news' => 'خبرهای جدید',
                            'links' => 'لینک‌ها / پست‌های مرتبط',
                            'banner' => 'بنر تبلیغات',
                            'custom' => 'سفارشی',
                        ])
                        ->required(),
                    Select::make('context')
                        ->label('صفحه / کانتکست')
                        ->options([
                            'crew_profile' => 'صفحه پروفایل عوامل (crew)',
                            'default' => 'پیش‌فرض',
                        ])
                        ->default('crew_profile')
                        ->required(),
                    KeyValue::make('config')
                        ->label('تنظیمات (مثلا limit برای تعداد، image و href برای بنر)')
                        ->keyLabel('کلید')
                        ->valueLabel('مقدار')
                        ->nullable(),
                    TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
                    Toggle::make('is_active')->label('فعال')->default(true),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('title')->label('عنوان')->placeholder('—')->searchable()->sortable(),
                TextColumn::make('type')->label('نوع')->badge()->sortable(),
                TextColumn::make('context')->label('کانتکست')->badge()->sortable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([])
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([])
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSidebarBlocks::route('/'),
            'create' => Pages\CreateSidebarBlock::route('/create'),
            'edit' => Pages\EditSidebarBlock::route('/{record}/edit'),
        ];
    }
}
