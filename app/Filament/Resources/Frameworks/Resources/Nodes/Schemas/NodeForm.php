<?php

namespace App\Filament\Resources\Frameworks\Resources\Nodes\Schemas;

use App\Enums\NodeColour;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Schema;

class NodeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('node_type_id')
                    ->relationship('type', 'name')
                    ->createOptionForm([
                        TextInput::make('name')
                            ->required(),
                    ])
                    ->required(),
                ToggleButtons::make('colour')
                    ->inline()
                    ->options(NodeColour::options())
                    ->colors(NodeColour::colours())
                    ->required(),
                TextInput::make('name')
                    ->required(),
                RichEditor::make('description')
                    ->columnSpanFull(),
                Toggle::make('show_after_children')
                    ->label('Show after child nodes')
                    ->helperText("Shows this node's content (e.g. questions) after its child nodes, instead of before them.")
                    ->default(false),
            ]);
    }
}
