<?php
namespace App\Services;
use App\Models\Product;
use App\Models\PdtProduct;
use App\Models\PdtCustomerDesignIntake;
class PdtCustomerBrief
{
 public function products(PdtCustomerDesignIntake $intake)
 {
 $products=PdtProduct::where('active',1)->get();
  $masters=Product::whereIn('id',array_column($intake->details['products'],'id'))->get()->keyBy('id');
  $requestedProducts=collect($intake->details['products'])->map(function($entry)use($products,$masters){
   $master=$masters->get($entry['id']);$images=[];
   foreach(['mockup_img_1','mockup_img_2','mockup_img_3','mockup_img'] as $field){$path=$master?$master->$field:null;if(!$path)continue;if(preg_match('~^https?://~i',$path))$images[]=$path;else $images[]=asset('assets').'/'.ltrim($path,'/');}
   return array_merge($entry,['has_model'=>$products->contains('product_id',$entry['id']),'images'=>array_values(array_unique($images))]);
  });
 return $requestedProducts;
 }
}
