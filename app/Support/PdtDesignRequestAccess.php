<?php
namespace App\Support;
use Illuminate\Support\Facades\Gate;
class PdtDesignRequestAccess
{
    public static function manage($user){return $user && Gate::forUser($user)->check('manage pdt design requests');}
    public static function create($user){return $user && Gate::forUser($user)->check('create pdt design requests');}
    public static function view($user){return $user && Gate::forUser($user)->check('view pdt design requests');}
    public static function action($user,$action){return $user && Gate::forUser($user)->check($action.' pdt request designs');}
    public static function request($user,$request){
        if(!self::view($user))return false;
        if(self::manage($user) || (int)$request->requested_by===(int)$user->id)return true;
        // Sales may follow a forwarded inquiry without receiving design-management rights.
        return (Gate::forUser($user)->check('view pdt inquiry details') || Gate::forUser($user)->check('view pdt customer requests')) &&
            \App\Models\PdtCustomerDesignIntake::where('design_request_id',$request->id)->exists();
    }
}
