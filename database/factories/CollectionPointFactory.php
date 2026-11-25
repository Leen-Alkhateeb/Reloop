<?php
namespace Database\Factories;
use App\Models\CollectionPoint;
use Illuminate\Database\Eloquent\Factories\Factory;
class CollectionPointFactory extends Factory
{
    protected $model=CollectionPoint::class;
    public function definition():array{return ['name'=>'ReLoop '.$this->faker->city().' Hub','city'=>$this->faker->city(),'address'=>$this->faker->streetAddress(),'phone'=>$this->faker->optional()->phoneNumber(),'working_hours'=>'Mon-Sat 09:00-18:00','latitude'=>null,'longitude'=>null,'is_active'=>true,'is_demo'=>false,'is_verified'=>false];}
}
