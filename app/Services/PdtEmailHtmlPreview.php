<?php
namespace App\Services;
class PdtEmailHtmlPreview{
 public function render(string $html):string{
  $previous=libxml_use_internal_errors(true);$doc=new \DOMDocument();
  try{$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);}
  finally{libxml_clear_errors();libxml_use_internal_errors($previous);}
  $xpath=new \DOMXPath($doc);
  foreach($xpath->query('//script|//iframe|//frame|//frameset|//object|//embed|//form|//input|//button|//textarea|//select|//meta|//base|//link|//svg|//math|//audio|//video|//source') as $node)$node->parentNode->removeChild($node);
  foreach($xpath->query('//*') as $node){
   $remove=[];foreach($node->attributes as $attribute)if(preg_match('/^on/i',$attribute->name)||in_array(strtolower($attribute->name),['srcdoc','srcset','background','action','formaction']))$remove[]=$attribute->name;
   foreach($remove as $name)$node->removeAttribute($name);
   if($node->hasAttribute('src')&&!preg_match('~^https://~i',trim($node->getAttribute('src'))))$node->removeAttribute('src');
   if($node->hasAttribute('href')){if(!preg_match('~^(https://|mailto:|tel:)~i',trim($node->getAttribute('href'))))$node->removeAttribute('href');else{$node->setAttribute('target','_blank');$node->setAttribute('rel','noopener noreferrer');}}
  }
  $head=$doc->getElementsByTagName('head')->item(0);if(!$head){$head=$doc->createElement('head');$doc->documentElement->insertBefore($head,$doc->documentElement->firstChild);}
  $meta=$doc->createElement('meta');$meta->setAttribute('charset','utf-8');$head->insertBefore($meta,$head->firstChild);
  $style=$doc->createElement('style','html,body{margin:0;min-height:0;overflow-wrap:anywhere;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6}img{max-width:100%}table{max-width:100%}');$head->appendChild($style);
  return $doc->saveHTML();
 }
}
