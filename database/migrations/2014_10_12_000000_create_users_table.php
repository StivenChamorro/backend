<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('last_name');
            $table->string('pic_profile')->nullable();//aqui se almacenará la foto de perfil
            $table->date('birthdate')->nullable();
            $table->string('email')->unique();
            $table->string('user')->unique()->nullable();
            $table->string('password');
            $table->string('role')->default('parent');
            $table->string('status')->default('active');
            $table->string('parent_pin_hash')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
