<?php

namespace App\Filament\Resources\MsBastTemplates\Schemas;

use App\Models\MsProjectType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsBastTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Template BAST')->columns(2)->columnSpanFull()->schema([
                TextInput::make('code')->label('Kode')->required()->maxLength(50)->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama Template')->required()->maxLength(128),
                Select::make('project_type_id')->label('Tipe Project')->searchable()->options(
                    fn () => MsProjectType::query()->where('active', true)->orderBy('name')->pluck('name', 'id'),
                )->helperText('Kosongkan bila berlaku untuk semua tipe project.'),
                TextInput::make('document_title')->label('Judul Dokumen')->required()->maxLength(255)->columnSpanFull(),
                Textarea::make('description')->label('Keterangan')->rows(3)->columnSpanFull(),
                Toggle::make('active')->label('Aktif')->default(true),
            ]),
        ]);
    }
}
