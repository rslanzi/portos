<?php

declare(strict_types=1);

namespace App\Filament\Resources\Applications\RelationManagers;

use Override;
use Filament\Tables\Table;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;
use Filament\Forms\Components\TextInput;
use App\Domain\Applications\Models\Category;
use App\Domain\Applications\Models\Application;
use App\Domain\Applications\Actions\SaveCategoryAction;
use Filament\Resources\RelationManagers\RelationManager;

final class CategoriesRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'categories';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Categories');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')
                ->label(__('Key'))
                ->required()
                ->maxLength(255)
                ->regex('/^[a-z0-9_]+$/')
                ->disabledOn('edit')
                ->unique(Category::class, 'key', ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('application_id', $this->application()->id)),

            TextInput::make('label')
                ->label(__('Label'))
                ->required()
                ->maxLength(255),

            Select::make('default_department_id')
                ->label(__('Default department'))
                ->options(fn (): array => $this->application()->departments()->pluck('name', 'departments.id')->all()),

            Toggle::make('active')
                ->label(__('Active'))
                ->default(true),

            TextInput::make('sort_order')
                ->label(__('Order'))
                ->integer()
                ->minValue(0)
                ->default(0),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Category'))
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('label')
                    ->label(__('Label')),

                TextColumn::make('key')
                    ->label(__('Key')),

                IconColumn::make('active')
                    ->label(__('Active'))
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(fn (array $data): Category => $this->save(null, $data)),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(fn (Category $record, array $data): Category => $this->save($record, $data)),
            ]);
    }

    /** @param array<string, mixed> $data */
    private function save(?Category $category, array $data): Category
    {
        return app(SaveCategoryAction::class)->execute(
            $this->application(),
            $category,
            $data['key'] ?? $category->key ?? '',
            $data['label'],
            $data['default_department_id'] ?? null,
            (bool) $data['active'],
            (int) $data['sort_order'],
        );
    }

    private function application(): Application
    {
        $application = $this->getOwnerRecord();
        abort_unless($application instanceof Application, 404);

        return $application;
    }
}
