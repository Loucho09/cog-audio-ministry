<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Training v2 slice 2: lesson text and quiz questions move into the database (edited in Filament by the super-admin).
// Additive, schema only: two new tables. Rows come from TrainingContentSeeder (run by the Filament lesson list, or by
// hand); until then each lesson falls back to config/lang. lesson_progress stays keyed by lesson key, untouched.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_lessons', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique(); // the code guide in config/training.php; never edited
            $table->string('title', 120);
            $table->string('summary', 300);
            $table->unsignedTinyInteger('minutes');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('published')->default(true);
            $table->timestamps();
        });

        Schema::create('training_quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('question', 300);
            $table->json('options');
            $table->unsignedTinyInteger('correct_index'); // server only, never sent to the browser
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_quiz_questions');
        Schema::dropIfExists('training_lessons');
    }
};
