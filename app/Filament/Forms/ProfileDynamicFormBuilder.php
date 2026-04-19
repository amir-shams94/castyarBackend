<?php

namespace App\Filament\Forms;

use App\Models\ProfileType;
use App\Models\ProfileTypeField;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class ProfileDynamicFormBuilder
{
    public static function schemaForProfileType(?int $profileTypeId): array
    {
        if (! $profileTypeId) {
            return [];
        }

        $profileType = ProfileType::with('fields')->find($profileTypeId);
        if (! $profileType) {
            return [];
        }

        $components = [];
        foreach ($profileType->fields as $field) {
            $component = self::componentForField($field);
            if ($component) {
                $components[] = $component;
            }
        }

        return $components;
    }

    private static function componentForField(ProfileTypeField $field): ?\Filament\Forms\Components\Component
    {
        $name = 'data.' . $field->key;
        $label = $field->label;
        $required = $field->is_required;
        $options = $field->options ?? [];

        $base = match ($field->type) {
            ProfileTypeField::TYPE_TEXT => TextInput::make($name)->label($label)->maxLength(255),
            ProfileTypeField::TYPE_TEXTAREA => Textarea::make($name)->label($label)->rows(4),
            ProfileTypeField::TYPE_RICH_TEXT => RichEditor::make($name)->label($label),
            ProfileTypeField::TYPE_NUMBER => TextInput::make($name)->label($label)->numeric(),
            ProfileTypeField::TYPE_DATE => DatePicker::make($name)->label($label)->native(false),
            ProfileTypeField::TYPE_SELECT => Select::make($name)
                ->label($label)
                ->options(self::selectOptionsFromField($field))
                ->searchable(),
            ProfileTypeField::TYPE_MULTISELECT => Select::make($name)
                ->label($label)
                ->options(self::selectOptionsFromField($field))
                ->multiple()
                ->searchable(),
            ProfileTypeField::TYPE_JSON => KeyValue::make($name)->label($label),
            ProfileTypeField::TYPE_FILE => FileUpload::make($name)
                ->label($label)
                ->acceptedFileTypes($options['accepted'] ? (array) $options['accepted'] : null)
                ->maxFiles(1),
            ProfileTypeField::TYPE_GALLERY => FileUpload::make($name)
                ->label($label)
                ->image()
                ->multiple()
                ->maxFiles($options['max'] ?? 50),
            ProfileTypeField::TYPE_VIDEO_GALLERY => FileUpload::make($name)
                ->label($label)
                ->acceptedFileTypes(['video/*'])
                ->multiple()
                ->maxFiles($options['max'] ?? 10),
            ProfileTypeField::TYPE_REPEATER => (function () use ($name, $label) {
                $valueInput = TextInput::make('value')->label('مقدار');
                return Repeater::make($name)
                    ->label($label)
                    ->schema([$valueInput])
                    ->simple($valueInput);
            })(),
            ProfileTypeField::TYPE_LIST => self::makeListRepeater($name, $label, $options),
            default => null,
        };

        if ($base && $required) {
            $base->required();
        }

        return $base;
    }

    /** لیست داینامیک: هر ردیف یک مورد (مثلاً یک مهارت)، ذخیره به صورت آرایهٔ رشته. */
    private static function makeListRepeater(string $name, string $label, array $options): Repeater
    {
        $itemLabel = $options['item_label'] ?? 'مورد';
        $valueField = TextInput::make('value')->label($itemLabel)->placeholder('مثلاً رقص، آواز، زبان انگلیسی');
        return Repeater::make($name)
            ->label($label)
            ->schema([$valueField])
            ->simple($valueField)
            ->addActionLabel('افزودن ' . $itemLabel)
            ->formatStateUsing(function ($state) {
                if (! is_array($state)) {
                    return [];
                }
                if (array_is_list($state) && (empty($state) || is_string($state[0] ?? null))) {
                    return array_map(fn ($s) => ['value' => $s], $state);
                }
                return $state;
            })
            ->dehydrateStateUsing(fn ($state) => array_values(array_filter(array_map(
                fn ($i) => is_array($i) ? trim((string) ($i['value'] ?? '')) : null,
                $state ?? []
            ), fn ($s) => $s !== '')));
    }

    private static function selectOptionsFromField(ProfileTypeField $field): array
    {
        $opts = $field->options ?? [];
        if (isset($opts['items']) && is_array($opts['items'])) {
            $out = [];
            foreach ($opts['items'] as $item) {
                $out[$item['value'] ?? $item] = $item['label'] ?? $item;
            }
            return $out;
        }
        return [];
    }

    /**
     * Normalize profile form data so Repeater/List fields get array of item arrays.
     * Call from EditProfile::mutateFormDataBeforeFill().
     */
    public static function normalizeDataForFill(?int $profileTypeId, array $data): array
    {
        if (! $profileTypeId || empty($data['data']) || ! is_array($data['data'])) {
            return $data;
        }

        $profileType = ProfileType::with('fields')->find($profileTypeId);
        if (! $profileType) {
            return $data;
        }

        foreach ($profileType->fields as $field) {
            if ($field->type === ProfileTypeField::TYPE_MULTISELECT) {
                $key = $field->key;
                $value = $data['data'][$key] ?? null;
                if (is_string($value)) {
                    $decoded = json_decode($value, true);
                    $data['data'][$key] = is_array($decoded) ? $decoded : [];
                }
                continue;
            }
            if ($field->type !== ProfileTypeField::TYPE_LIST && $field->type !== ProfileTypeField::TYPE_REPEATER) {
                continue;
            }
            $key = $field->key;
            $value = $data['data'][$key] ?? null;
            if ($value === null) {
                continue;
            }
            $data['data'][$key] = self::normalizeListValue($value);
        }

        return $data;
    }

    private static function normalizeListValue(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($value)) {
            return [];
        }
        if (array_is_list($value) && (empty($value) || is_string($value[0] ?? null))) {
            return array_map(fn ($s) => ['value' => $s], $value);
        }
        return $value;
    }
}
