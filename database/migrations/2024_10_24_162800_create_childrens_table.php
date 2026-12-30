<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('childrens', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('lastname')->nullable();
            $table->date('birthdate')->nullable();
            $table->string('nickname');
            $table->string('relation')->nullable();
            $table->string('avatar')->nullable(); //este campo alamcena la url de la imagen
            $table->foreignId('avatar_article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->string('gender')->nullable();
            $table->integer('diamonds')->default(0);
            $table->foreignId('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->text('about')->nullable(); // Agregar el campo about
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('childrens');
    }
};
