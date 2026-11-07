<?php

namespace App\Http\Controllers;

use Validator;
use Illuminate\Http\Request;
use App\Models\Projectsvariable;

class ProjectSettings extends Controller
{
    public function updateProjectPassword(Request $request) {
      $validator = validator::make($request->all(),[
        'new_password' => 'required',
        'old_password' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
      }
      $pv = Projectsvariable::find(1);
      if ($pv == null) {
          return ['result'=>'failed','error'=>'no project variables '];
      }
      if (password_verify($request->old_password,$pv->projectPassword)) {
          $pass = password_hash($request->input('new_password'), PASSWORD_DEFAULT);
          $pv->projectPassword = $pass ;
          $pv->save();
          return ['result'=>'success','error'=>''];
      }
      else {
         return ['result'=>'failed','error'=>'old password is invailed']; 
      }
      
    }

    public function getProjectVariables(Request $request) {
        // pms_linked: the reservations of this hotel come from its PMS (the reception of GRMS does not book, extend, check out or move)
        $variables = Projectsvariable::all()->first();
        return $variables === null ? $variables : array_merge($variables->toArray(), ['pms_linked' => \App\Models\PmsSetting::current()->isLinked()]);
    }
}
