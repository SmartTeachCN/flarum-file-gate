<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

// The legacy URL can point to either column. Preserve duplicates so ambiguous paths remain denied.
return ['up' => static function (Builder $schema) {
    foreach (['path', 'thumbnail_path'] as $column) {
        if (!$schema->hasIndex('fof_upload_files', [$column])) {
            $schema->table('fof_upload_files', fn (Blueprint $t) => $t->index($column, 'file_gate_'.$column));
        }
    }
}];
