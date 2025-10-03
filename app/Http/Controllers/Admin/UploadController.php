<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    //
    public function storeUpload(Request $request){
        // dd($request->all());
        $fileName=$request->file('file')->getClientOriginalName();
        $path=$request->file('file')->storeAs('images/uploads', $fileName, 'public');
        return response()->json(['location'=>"/storage/$path"]); 
        
        $imgpath = request()->file('file')->store('images/uploads', 'public'); 
        return response()->json(['location' => "/storage/$imgpath"]);
    }
}
