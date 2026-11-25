<?php
namespace Database\Factories;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    protected $model=Category::class;
    public function definition():array
    {
        $name=$this->faker->unique()->words(2,true);
        return ['name_ar'=>'فئة تجريبية','name_en'=>ucfirst($name),'slug'=>Str::slug($name),'base_points'=>$this->faker->numberBetween(15,120),'is_active'=>true];
    }
}
