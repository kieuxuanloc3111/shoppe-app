<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Comment;
use App\Models\Rate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class BlogController extends Controller
{
    //
    public $successStatus = 200;

    public function index()
    {
        $blogs = Blog::orderBy('created_at','desc')->paginate(5);

        return response()->json([
            'blog' => $blogs
        ], $this->successStatus);
    }
    public function detail($id){
        $blog = Blog::find($id);
        if (!$blog) {
        return response()->json([
            'response' => 'error',
            'message' => 'Blog not found'
        ], 404);
        }

        $prevBlog = Blog::where('id' , '<' , $id) 
                        ->orderBy('id', 'desc')->first();
        $nextBlog = Blog::where('id' , '>' , $id) 
                        ->orderBy('id', 'asc')->first();

        return response()->json([
            'response' => 'success',
            'data' => $blog,
            'prev' => $prevBlog,
            'next' => $nextBlog
        ], $this->successStatus);
    }
    public function getComment($id)
    {
        $comments = Comment::where('blog_id',$id)
                    ->orderBy('created_at','asc')
                    ->get();

        return response()->json([
            'response' => 'success',
            'data' => $comments
        ],200);
    }
    public function storeComment(Request $request, $id)
    {
        $user = Auth::user();

        if(!$user){
            return response()->json([
                'response' => 'error',
                'message' => 'Unauthenticated'
            ],401);
        }

        $blog = Blog::findOrFail($id);
        $data = $request->validate([
            'comment'    => 'required|string|max:2000',
            'id_comment' => 'nullable|integer',
        ]);

        // trả lời: comment cha phải thuộc đúng blog này
        $parentId = !empty($data['id_comment']) ? $data['id_comment'] : null;
        if ($parentId && !Comment::where('id', $parentId)->where('blog_id', $blog->id)->exists()) {
            return response()->json(['response' => 'error', 'message' => 'Bình luận gốc không tồn tại'], 422);
        }

        // danh tính lấy từ token, KHÔNG từ request (chống mạo danh người khác)
        $comment = Comment::create([
            'blog_id' => $blog->id,
            'user_id' => $user->id,
            'parent_id' => $parentId,
            'level' => $parentId ? 1 : 0,
            'content' => $data['comment'],
            'user_name' => $user->name,
            'user_avatar' => $user->avatar
        ]);

        return response()->json([
            'response' => 'success',
            'data' => $comment
        ],200);
    }
    public function getRate($id)
    {
        $rates = Rate::where('blog_id',$id)->get();

        return response()->json([
            'response' => 'success',
            'data' => $rates
        ],200);
    }

    public function storeRate(Request $request,$id)
    {
        $user = Auth::user();

        if(!$user){
            return response()->json([
                'response'=>'error',
                'message'=>'Unauthenticated'
            ],401);
        }

        Blog::findOrFail($id);
        $request->validate(['rate' => 'required|integer|between:1,5']);

        $rate = Rate::where('blog_id',$id)
                ->where('user_id',$user->id)
                ->first();

        if($rate){

            $rate->rate = $request->rate;
            $rate->save();

        }else{

            $rate = Rate::create([
                'user_id'=>$user->id,
                'blog_id'=>$id,
                'rate'=>$request->rate
            ]);

        }

        return response()->json([
            'response'=>'success',
            'data'=>$rate
        ],200);
    }
    
}
