<?php
namespace App\Services;
use Illuminate\Support\Facades\Log;
class PdtCustomerIntakeNotifier{
 public function received($intake):void{
  $values=$this->values($intake);
  $replacements=[];foreach($values as $key=>$value)$replacements['{{'.$key.'}}']=e((string)$value);
  try{app(NotificationBuilderService::class)->sendNotification('key_notification_pdt_customer_intake',$replacements,['new_notification'=>1,'target_notification_field'=>'key_notification_pdt_customer_intake']);}catch(\Throwable $e){Log::warning('Customer design intake notification failed',['intake_id'=>$intake->id]);}
  // Staff recipients and the customer recipient toggle are controlled by System Configuration.
  $this->email('key_email_pdt_customer_intake',$values,$intake,'sales');
  $this->email('key_email_pdt_customer_intake_confirmation',array_merge($values,['custom_email'=>$intake->email]),$intake,'customer');
 }
 public function values($intake):array{
  $source=$intake->details['source'] ?? 'design_intake';
  $type=['sales_meeting'=>'Sales meeting request','pdt_workspace'=>'Customized design inquiry'][''.$source] ?? 'Design request';
  $next=$source==='sales_meeting'?'Our sales team will contact you to arrange a one-on-one meeting.':'Our sales team will review your request and follow up to discuss your team gear and next steps.';
  $values=['intake_id'=>$intake->id,'inquiry_reference'=>'EC Inquiry #'.$intake->id,'inquiry_type'=>$type,'club'=>$intake->club,'customer_name'=>$intake->customer_name,'customer_email'=>$intake->email,'customer_phone'=>$intake->phone ?? '','intake_url'=>route('pdt.customer-intakes.show',$intake),'product_names'=>collect($intake->details['products'] ?? [])->pluck('name')->implode(', ') ?: 'Not specified','design_count'=>count($intake->details['designs'] ?? []),'submitted_at'=>$intake->created_at?$intake->created_at->format('M d, Y H:i'):'','next_steps'=>$next];
  return $values;
 }
 private function email($key,array $values,$intake,$channel):void{
  $id=$intake->id;
  try{if(!app(PdtInquiryEmailService::class)->send($intake,$key,$values,$channel))Log::warning('Inquiry email was not sent; check System Configuration',['intake_id'=>$id,'template_key'=>$key]);}
  catch(\Throwable $e){Log::warning('Inquiry email failed',['intake_id'=>$id,'template_key'=>$key]);}
 }
}
