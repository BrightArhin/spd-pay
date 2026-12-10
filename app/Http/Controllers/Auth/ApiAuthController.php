<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ApiAuthController extends Controller
{
    // No register(): accounts are created by an Admin only. The old one took every field the
    // caller sent, including role_id, so anyone could have made themselves an Admin.

    public function login(Request $request){
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|string',
            'password'=>'required|min:6|string'
        ]);
        if($validator->fails()){
            return response(['errors'=>$validator->errors()->all(),422]);
        }

        $user = User::where('email', $request->email)->first();
        if($user){
            if(Hash::check($request->password, $user->password)){
                $token = $user->createToken('Laravel Password Grant Client')->accessToken;
                $response = ['token'=>$token];
                return response($response, 200) ;
            }else{
                return response(['message'=>'Incorrect credentials'],422);
            }
        }else{
            return response(['message'=>'Incorrect credentials'],422);
        }
    }

    public function logout(Request $request){
        $token = $request->user()->token();
        $token->revoke();
        return response(['message'=>'Logout successful'], 200);
    }
}
