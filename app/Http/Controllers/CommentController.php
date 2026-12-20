<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommentController extends Controller
{
    public function store(Request $request, $id)
    {
        if (!session()->has('user')) {
            return redirect('/login');
        }

        $data = $request->validate(['content' => ['required', 'string', 'max:1000']]);

        abort_if(!DB::table('Recipes')->where('recipe_id', $id)->exists(), 404);

        DB::transaction(function () use ($id, $data) {
            DB::table('Comments')->insert([
                'comment_id' => Str::uuid()->toString(),
                'recipe_id'  => $id,
                'user_id'    => session('user.user_id'),
                'text'       => trim($data['content']),
                'likes'      => 0,
                'created_at' => now(),
            ]);

            DB::table('Recipes')->where('recipe_id', $id)
                ->update(['comment_count' => DB::raw('coalesce(comment_count, 0) + 1')]);
        });

        return redirect("/recipedetail/{$id}#comments")->with('success', 'Comment posted!');
    }

    private function ownedCommentOrFail($commentId)
    {
        $comment = DB::table('Comments')->where('comment_id', $commentId)->first();
        abort_if(!$comment, 404);
        abort_if((string) $comment->user_id !== (string) session('user.user_id'), 403, 'You can only change your own comments.');

        return $comment;
    }

    public function update(Request $request, $commentId)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $comment = $this->ownedCommentOrFail($commentId);   // 403 kalau bukan pemilik

        $data = $request->validate(['content' => ['required', 'string', 'max:1000']]);

        DB::table('Comments')
            ->where('comment_id', $commentId)
            ->where('user_id', session('user.user_id'))      // lapisan keamanan kedua
            ->update(['text' => trim($data['content'])]);

        return redirect("/recipedetail/{$comment->recipe_id}#comments")->with('success', 'Comment updated!');
    }

    public function destroy($commentId)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $comment = $this->ownedCommentOrFail($commentId);   // 403 kalau bukan pemilik

        DB::transaction(function () use ($commentId, $comment) {
            DB::table('CommentReplies')->where('comment_id', $commentId)->delete();

            $deleted = DB::table('Comments')
                ->where('comment_id', $commentId)
                ->where('user_id', session('user.user_id'))
                ->delete();

            if ($deleted) {
                DB::table('Recipes')->where('recipe_id', $comment->recipe_id)
                    ->update(['comment_count' => DB::raw('greatest(coalesce(comment_count, 0) - 1, 0)')]);
            }
        });

        return redirect("/recipedetail/{$comment->recipe_id}#comments")->with('success', 'Comment deleted.');
    }

    public function reply(Request $request, $commentId)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $comment = DB::table('Comments')->where('comment_id', $commentId)->first();
        abort_if(!$comment, 404);

        $data = $request->validate(['reply' => ['required', 'string', 'max:1000']]);

        DB::table('CommentReplies')->insert([
            'reply_id'   => Str::uuid()->toString(),
            'comment_id' => $commentId,
            'user_id'    => session('user.user_id'),
            'text'       => trim($data['reply']),
            'likes'      => 0,
            'created_at' => now(),
        ]);

        return redirect("/recipedetail/{$comment->recipe_id}#comment-{$commentId}")->with('success', 'Reply posted!');
    }

    public function destroyReply($replyId)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $reply = DB::table('CommentReplies')->where('reply_id', $replyId)->first();
        abort_if(!$reply, 404);
        abort_if((string) $reply->user_id !== (string) session('user.user_id'), 403, 'You can only delete your own replies.');

        $comment = DB::table('Comments')->where('comment_id', $reply->comment_id)->first();
        abort_if(!$comment, 404);

        DB::table('CommentReplies')
            ->where('reply_id', $replyId)
            ->where('user_id', session('user.user_id'))   // lapisan keamanan kedua
            ->delete();

        return redirect("/recipedetail/{$comment->recipe_id}#comment-{$comment->comment_id}")->with('success', 'Reply deleted.');
    }

    public function updateReply(Request $request, $replyId)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $reply = DB::table('CommentReplies')->where('reply_id', $replyId)->first();
        abort_if(!$reply, 404);
        abort_if((string) $reply->user_id !== (string) session('user.user_id'), 403, 'You can only edit your own replies.');

        $comment = DB::table('Comments')->where('comment_id', $reply->comment_id)->first();
        abort_if(!$comment, 404);

        $data = $request->validate(['reply' => ['required', 'string', 'max:1000']]);

        DB::table('CommentReplies')
            ->where('reply_id', $replyId)
            ->where('user_id', session('user.user_id'))   // lapisan keamanan kedua
            ->update(['text' => trim($data['reply'])]);

        return redirect("/recipedetail/{$comment->recipe_id}#comment-{$comment->comment_id}")->with('success', 'Reply updated!');
    }
}