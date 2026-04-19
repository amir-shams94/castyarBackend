<?php

namespace App\Filament\Resources\ProfileTypeResource\RelationManagers;

use App\Models\ProfileTypeField;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Builder;

class FieldsRelationManager extends RelationManager
{
    protected static string $relationship = 'fields';

    protected static ?string $title = 'فیلدهای پروفایل';

    protected static ?string $recordTitleAttribute = 'label';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('key')
                    ->label('کلید (انگلیسی، یکتا)')
                    ->required()
                    ->maxLength(80)
                    ->regex('/^[a-z0-9_]+$/')
                    ->rules([
                        \Illuminate\Validation\Rule::unique('profile_type_fields', 'key')
                            ->where('profile_type_id', $this->ownerRecord->id)
                            ->ignore($this->mountedTableActionRecord),
                    ]),
                TextInput::make('label')->label('برچسب (فارسی)')->required()->maxLength(120),
                Select::make('type')
                    ->label('نوع فیلد')
                    ->options(ProfileTypeField::typeLabels())
                    ->required()
                    ->live(),

                // گزینه‌های انتخابی — فقط برای select و multiselect نمایش داده می‌شود
                Section::make('گزینه‌های انتخابی')
                    ->description('هر گزینه یک مقدار (value) و یک برچسب نمایشی (label) دارد.')
                    ->schema([
                        Repeater::make('options.items')
                            ->label('گزینه‌ها')
                            ->schema([
                                TextInput::make('value')
                                    ->label('مقدار (انگلیسی)')
                                    ->required()
                                    ->maxLength(80),
                                TextInput::make('label')
                                    ->label('برچسب نمایشی (فارسی)')
                                    ->required()
                                    ->maxLength(120),
                            ])
                            ->columns(2)
                            ->addActionLabel('افزودن گزینه')
                            ->reorderable()
                            ->collapsible()
                            ->defaultItems(0),
                    ])
                    ->visible(fn (Get $get) => in_array($get('type'), [
                        ProfileTypeField::TYPE_SELECT,
                        ProfileTypeField::TYPE_MULTISELECT,
                    ], true))
                    ->collapsible(),

                // تنظیمات فایل/گالری — فقط برای file, gallery, video_gallery
                Section::make('تنظیمات فایل')
                    ->description('فرمت‌های مجاز (مثلاً image/*, application/pdf) و حداکثر تعداد فایل.')
                    ->schema([
                        TextInput::make('options.accepted')
                            ->label('فرمت‌های مجاز (accepted)')
                            ->placeholder('مثلاً image/* یا application/pdf')
                            ->maxLength(200),
                        TextInput::make('options.max')
                            ->label('حداکثر تعداد فایل')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(200),
                    ])
                    ->visible(fn (Get $get) => in_array($get('type'), [
                        ProfileTypeField::TYPE_FILE,
                        ProfileTypeField::TYPE_GALLERY,
                        ProfileTypeField::TYPE_VIDEO_GALLERY,
                    ], true))
                    ->collapsible(),

                // تنظیمات list
                Section::make('تنظیمات لیست داینامیک')
                    ->schema([
                        TextInput::make('options.item_label')
                            ->label('نام هر مورد (مثلاً: مهارت، جایزه)')
                            ->placeholder('مهارت')
                            ->maxLength(60),
                    ])
                    ->visible(fn (Get $get) => $get('type') === ProfileTypeField::TYPE_LIST)
                    ->collapsible(),

                Toggle::make('is_required')->label('اجباری')->default(false),
                TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->columns([
                TextColumn::make('key')->label('کلید'),
                TextColumn::make('label')->label('برچسب'),
                TextColumn::make('type')->label('نوع')->formatStateUsing(fn ($state) => ProfileTypeField::typeLabels()[$state] ?? $state),
                TextColumn::make('is_required')->label('اجباری')->badge()->formatStateUsing(fn ($state) => $state ? 'بله' : 'خیر'),
                TextColumn::make('sort_order')->label('ترتیب'),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->headerActions([
                CreateAction::make(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([]);
    }
}
