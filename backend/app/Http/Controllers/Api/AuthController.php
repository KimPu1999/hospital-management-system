<?php
namespace App\Http\Controllers\Api;
use App\Models\User; use Illuminate\Http\Request; use Illuminate\Support\Facades\Hash;
class AuthController {
    public function login(Request $request) { $data=$request->validate(['email'=>'required|email','password'=>'required|string']); $user=User::where('email',$data['email'])->first(); if(!$user || !Hash::check($data['password'],$user->password)) return response()->json(['success'=>false,'message'=>'Invalid credentials','code'=>'INVALID_CREDENTIALS'],401); return response()->json(['success'=>true,'message'=>'Login successful','data'=>['user'=>$user,'token'=>$user->createToken('web')->plainTextToken]]); }
    public function logout(Request $request) { $request->user()->currentAccessToken()?->delete(); return response()->json(['success'=>true,'message'=>'Logged out']); }
    public function me(Request $request) { return response()->json(['success'=>true,'data'=>['user'=>$request->user()]]); }
}

