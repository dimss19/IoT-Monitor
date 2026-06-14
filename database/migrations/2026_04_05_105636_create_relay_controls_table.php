<?php




use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;




return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::create('relay_controls', function (Blueprint $table) {
        $table->id();
        $table->string('relay_control');
        $table->enum('status', ['0', '1'])->default('0');
        $table->timestamps();
    });
}




    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('relay_controls');
    }
};


