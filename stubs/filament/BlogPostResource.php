<?php

namespace App\Filament\Resources\BlogPosts;

use App\Models\BlogPost;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BlogPostResource extends Resource
{
    protected static ?string $model = BlogPost::class;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(255),
            TextInput::make('slug')->required()->maxLength(255)->unique(ignoreRecord: true),
            DateTimePicker::make('published_at')->helperText('Empty: the post is a draft.'),
            TextInput::make('author')->maxLength(255),
            MarkdownEditor::make('markdown')->label('Text')->required()->columnSpanFull(),
            Textarea::make('excerpt')->columnSpanFull(),
            TagsInput::make('tags')->columnSpanFull(),
            TextInput::make('image_url')->label('Image address'),
            TextInput::make('image_alt')->label('Image description'),
            TextInput::make('seo_title')->label('SEO title')->maxLength(255),
            Textarea::make('seo_description')->label('SEO description'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->wrap(),
                TextColumn::make('author'),
                TextColumn::make('published_at')->label('Published')->dateTime()->placeholder('Draft')->sortable(),
                TextColumn::make('updated_at')->label('Updated')->since()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBlogPosts::route('/'),
            'create' => Pages\CreateBlogPost::route('/create'),
            'edit' => Pages\EditBlogPost::route('/{record}/edit'),
        ];
    }
}
