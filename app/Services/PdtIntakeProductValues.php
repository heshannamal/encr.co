<?php
namespace App\Services;

class PdtIntakeProductValues
{
 public function forProduct($product)
 {
  $fabricIds=$product->productFabrics->pluck('fabric_id');
  if($product->standard_fabric)$fabricIds->push($product->standard_fabric);
  if($product->fabric_id)$fabricIds->push($product->fabric_id);
  $embellishmentIds=$product->productEmbellishmentTypes->pluck('embellishment_type_id');
  if($product->type_of_embellishment)$embellishmentIds->push($product->type_of_embellishment);
  return [
   'fabric'=>\App\Models\Fabric::whereIn('id',$fabricIds->unique())->pluck('fabric_name')->filter()->unique()->implode(', '),
   'embellishment'=>\App\Models\EmbellishmentType::whereIn('id',$embellishmentIds->unique())->pluck('embellishment_name')->filter()->unique()->implode(', '),
  ];
 }
}
