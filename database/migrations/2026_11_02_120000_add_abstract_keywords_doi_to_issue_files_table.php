<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('issue_files', function (Blueprint $table) {
            $table->text('abstract_ka')->nullable();
            $table->text('abstract_en')->nullable();
            $table->string('keywords_ka', 500)->nullable();
            $table->string('keywords_en', 500)->nullable();
            $table->string('doi')->nullable();
        });
    }

    public function down()
    {
        Schema::table('issue_files', function (Blueprint $table) {
            $table->dropColumn(['abstract_ka', 'abstract_en', 'keywords_ka', 'keywords_en', 'doi']);
        });
    }
};
