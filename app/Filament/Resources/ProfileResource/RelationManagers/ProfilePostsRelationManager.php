<?php

namespace App\Filament\Resources\ProfileResource\RelationManagers;

use App\Models\ProfilePost;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProfilePostsRelationManager extends RelationManager
{
    protected static string $relationship = 'profilePosts';

    protected static ?string $title = 'پست‌ها و استوری‌ها';

    protected static ?string $recordTitleAttribute = 'title';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('type')
                    ->label('نوع')
                    ->options([
                        ProfilePost::TYPE_POST => 'پست',
                        ProfilePost::TYPE_STORY => 'استوری',
                    ])
                    ->required()
                    ->live()
                    ->default(ProfilePost::TYPE_POST),
                TextInput::make('title')->label('عنوان')->maxLength(255)->nullable(),
                Textarea::make('caption')->label('کپشن')->rows(3)->nullable(),
                FileUpload::make('image_path')
                    ->label('تصویر')
                    ->image()
                    ->directory('profile-posts')
                    ->nullable(),
                DateTimePicker::make('expires_at')
                    ->label('انقضا (برای استوری، مثلاً ۲۴ ساعت)')
                    ->nullable()
                    ->visible(fn ($get) => $get('type') === ProfilePost::TYPE_STORY),
                Toggle::make('is_published')->label('منتشر شده')->default(true),
                DateTimePicker::make('published_at')->label('زمان انتشار')->nullable(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('type')->label('نوع')->badge()->formatStateUsing(fn ($state) => $state === ProfilePost::TYPE_STORY ? 'استوری' : 'پست'),
                TextColumn::make('title')->label('عنوان')->limit(40)->placeholder('—'),
                TextColumn::make('caption')->label('کپشن')->limit(30)->placeholder('—'),
                ImageColumn::make('image_path')
                    ->label('تصویر')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('expires_at')->label('انقضا')->dateTime('Y/m/d H:i')->placeholder('—'),
                IconColumn::make('is_published')->label('منتشر')->boolean(),
                TextColumn::make('published_at')->label('زمان انتشار')->dateTime('Y/m/d H:i')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('نوع')
                    ->options([
                        ProfilePost::TYPE_POST => 'پست',
                        ProfilePost::TYPE_STORY => 'استوری',
                    ]),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('افزودن پست/استوری')
                    ->mutateFormDataUsing(function (array $data): array {
                        if (($data['type'] ?? '') === ProfilePost::TYPE_STORY && empty($data['expires_at'])) {
                            $data['expires_at'] = now()->addDay();
                        }
                        if (empty($data['published_at']) && ($data['is_published'] ?? true)) {
                            $data['published_at'] = now();
                        }
                        return $data;
                    }),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }
}
