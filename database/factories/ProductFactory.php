<?php
namespace Database\Factories;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model=Product::class;
    public function definition():array
    {
        $name=$this->faker->unique()->words(3,true);
        return ['category_id'=>Category::factory(),'seller_id'=>User::factory(),'name_ar'=>'جهاز إلكتروني مستعمل','name_en'=>ucfirst($name),'slug'=>Str::slug($name).'-'.$this->faker->unique()->numerify('###'),'description'=>$this->faker->sentence(14),'price'=>$this->faker->randomFloat(2,35,900),'grade'=>$this->faker->randomElement(['A','B','C','D']),'condition'=>$this->faker->randomElement(['excellent','good','fair','new']),'stock'=>1,'status'=>'available'];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Product $product): void {
            if (! $product->images()->exists()) {
                ProductImage::factory()->for($product)->create();
            }
        });
    }
}
