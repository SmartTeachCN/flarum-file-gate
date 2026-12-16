<?php
use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

return Migration::createTable('file_access_holds', function (Blueprint $table) {
    $table->unsignedInteger('file_id')->primary();
    $table->string('reason', 64);
});
