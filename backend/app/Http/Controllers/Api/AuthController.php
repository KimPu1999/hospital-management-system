<?php
namespace App\Http\Controllers\Api;
use App\Models\User; use Illuminate\Http\Request; use Illuminate\Support\Facades\Hash;
class AuthController {
    public function login(Request $request) { $data=$request->validate(['email'=>'required|email','password'=>'required|string']); $user=User::where('email',$data['email'])->first(); if(!$user || !Hash::check($data['password'],$user->password)) return response()->json(['success'=>false,'message'=>'Invalid credentials','code'=>'INVALID_CREDENTIALS'],401); return response()->json(['success'=>true,'message'=>'Login successful','data'=>['user'=>$user,'token'=>$user->createToken('web')->plainTextToken]]); }
    public function logout(Request $request) { $request->user()->currentAccessToken()?->delete(); return response()->json(['success'=>true,'message'=>'Logged out']); }
    public function me(Request $request) { return response()->json(['success'=>true,'data'=>['user'=>$request->user()]]); }
    public function mfaStatus(Request $request) { return response()->json(['success'=>true,'data'=>['enabled'=>false,'required'=>false,'enrollment'=>'not_configured']]); }
    public function sessions(Request $request) { return response()->json(['success'=>true,'data'=>[],'meta'=>['pagination'=>['page'=>1,'per_page'=>25,'total'=>0]]]); }
    public function changePassword(Request $request) { $request->validate(['current_password'=>'required|string','password'=>'required|string|min:12|confirmed']); return response()->json(['success'=>false,'message'=>'Password change requires the configured Laravel application service.','code'=>'NOT_CONFIGURED'],503); }
}

