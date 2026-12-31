<?php

namespace App\Http\Controllers;

use App\Models\Kudos;
use App\Models\KudoLike;
use App\Models\KudoComment;
use App\Models\KudoRedemption;
use App\Models\KudosSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class KudosController extends Controller
{
    /**
     * Taqdeer Recognition Feed & Employee Wallet
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Kudos::with([
            'sender:id,name,email,avatar,employee_id,position_id',
            'sender.position:id,title',
            'receiver:id,name,email,avatar,employee_id,position_id',
            'receiver.position:id,title',
            'likes:id,kudo_id,user_id',
            'comments.user:id,name,avatar',
        ]);

        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        $feed = $query->latest()->paginate(15);

        // Transform with user_has_liked
        $feed->getCollection()->transform(function ($item) use ($user) {
            $item->user_has_liked = $user ? $item->likes->contains('user_id', $user->id) : false;
            return $item;
        });

        // Config
        $generalConfig = KudosSetting::getVal('general_config', [
            'monthly_engagement_budget' => 50,
            'points_per_like' => 4,
            'engagement_to_wallet_conversion_ratio' => 1.0,
        ]);
        $categoriesConfig = KudosSetting::getVal('post_categories', []);
        $awardTiersConfig = KudosSetting::getVal('award_tiers', []);

        // User stats
        $totalEarned = Kudos::where('receiver_id', $user->id)->sum('points');
        $totalLikes = Kudos::where('receiver_id', $user->id)->sum('likes_count') * ($generalConfig['points_per_like'] ?? 4);
        $totalRedeemed = KudoRedemption::where('user_id', $user->id)->whereIn('status', ['pending', 'processed', 'paid'])->sum('points_spent');
        
        // Converted engagement points from interactions
        $engagementConverted = (int)($user->engagement_points_spent_month * ($generalConfig['engagement_to_wallet_conversion_ratio'] ?? 1.0));
        
        $currentBalance = max(0, ($totalEarned + $totalLikes + $engagementConverted) - $totalRedeemed);

        return response()->json([
            'feed' => $feed,
            'user_stats' => [
                'current_points_balance' => $currentBalance,
                'engagement_points_balance' => $user->engagement_points_balance ?? 50,
                'engagement_points_spent_month' => $user->engagement_points_spent_month ?? 0,
                'monthly_allowance' => $generalConfig['monthly_engagement_budget'] ?? 50,
                'quarterly_redeemed' => $totalRedeemed,
                'max_quarterly_redeem' => 2500,
            ],
            'categories_config' => $categoriesConfig,
            'award_tiers' => $awardTiersConfig,
            'general_config' => $generalConfig,
        ]);
    }

    /**
     * Submit recognition / post
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'category' => 'required|string',
            'message' => 'required|string|min:5',
            'core_value' => 'nullable|string',
            'badge_type' => 'nullable|string',
            'team_members_json' => 'nullable|array',
            'image_url' => 'nullable|string',
        ]);

        $categories = KudosSetting::getVal('post_categories', []);
        $catMeta = $categories[$validated['category']] ?? null;

        // Per-user category restriction (controlled by Super Admin)
        $userAllowedMap = KudosSetting::getVal('user_allowed_categories', []);
        if (!$user->isSuperAdmin() && array_key_exists((string) $user->id, $userAllowedMap)) {
            $allowedForUser = $userAllowedMap[(string) $user->id] ?? [];
            if (!in_array($validated['category'], $allowedForUser)) {
                return response()->json([
                    'message' => 'ليس لديك صلاحية لنشر هذه الفئة من التقدير.',
                ], 403);
            }
        } elseif ($catMeta && !empty($catMeta['allowed_roles']) && !in_array('all', $catMeta['allowed_roles'])) {
            $userRoleSlug = $user->role?->slug ?? 'employee';
            if (!$user->isSuperAdmin() && !in_array($userRoleSlug, $catMeta['allowed_roles'])) {
                return response()->json([
                    'message' => 'ليس لديك صلاحية لنشر هذا النوع من التقدير.',
                ], 403);
            }
        }

        $points = $catMeta['points'] ?? 8;

        $kudo = Kudos::create([
            'sender_id' => $user->id,
            'receiver_id' => $validated['receiver_id'],
            'company_id' => $user->company_id,
            'core_value' => $validated['core_value'] ?? 'Innovation',
            'category' => $validated['category'],
            'points' => $points,
            'badge_type' => $validated['badge_type'] ?? null,
            'team_members_json' => $validated['team_members_json'] ?? null,
            'image_url' => $validated['image_url'] ?? null,
            'message' => $validated['message'],
        ]);

        return response()->json([
            'message' => 'Recognition post published successfully!',
            'kudo' => $kudo->load(['sender', 'receiver']),
        ], 201);
    }

    /**
     * Toggle like: uses 1 point from user's engagement balance
     * and adds points to the post recipient.
     */
    public function toggleLike(Request $request, Kudos $kudo): JsonResponse
    {
        $user = $request->user();
        $userId = $user->id;
        $existing = KudoLike::where('kudo_id', $kudo->id)->where('user_id', $userId)->first();

        if ($existing) {
            $existing->delete();
            $kudo->decrement('likes_count');
            $liked = false;
        } else {
            // Deduct 1 engagement point if available
            if ($user->engagement_points_balance > 0) {
                $user->decrement('engagement_points_balance', 1);
                $user->increment('engagement_points_spent_month', 1);
            }
            KudoLike::create(['kudo_id' => $kudo->id, 'user_id' => $userId]);
            $kudo->increment('likes_count');
            $liked = true;
        }

        return response()->json([
            'liked' => $liked,
            'likes_count' => $kudo->fresh()->likes_count,
            'engagement_points_balance' => $user->fresh()->engagement_points_balance,
        ]);
    }

    /**
     * Add comment to post
     */
    public function addComment(Request $request, Kudos $kudo): JsonResponse
    {
        $validated = $request->validate([
            'comment' => 'required|string|max:1000',
        ]);

        $comment = KudoComment::create([
            'kudo_id' => $kudo->id,
            'user_id' => $request->user()->id,
            'comment' => $validated['comment'],
        ]);

        return response()->json([
            'comment' => $comment->load('user:id,name,avatar'),
        ], 201);
    }

    /**
     * Delete post (Super Admin or author)
     */
    public function destroy(Request $request, Kudos $kudo): JsonResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $kudo->sender_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $kudo->delete();

        return response()->json([
            'message' => 'تم حذف منشور التقدير بنجاح.',
        ]);
    }

    /**
     * Delete comment (Super Admin or author)
     */
    public function destroyComment(Request $request, KudoComment $comment): JsonResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $comment->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $comment->delete();

        return response()->json([
            'message' => 'تم حذف التعليق بنجاح.',
        ]);
    }

    /**
     * Super Admin - Get & Update Kudos Global Rules
     */
    public function getAdminSettings(Request $request): JsonResponse
    {
        return response()->json([
            'general_config' => KudosSetting::getVal('general_config', []),
            'post_categories' => KudosSetting::getVal('post_categories', []),
            'award_tiers' => KudosSetting::getVal('award_tiers', []),
            'recent_posts' => Kudos::with(['sender:id,name', 'receiver:id,name'])->latest()->take(20)->get(),
        ]);
    }

    public function updateAdminSettings(Request $request): JsonResponse
    {
        if ($request->has('general_config')) {
            KudosSetting::setVal('general_config', $request->input('general_config'));
        }
        if ($request->has('post_categories')) {
            KudosSetting::setVal('post_categories', $request->input('post_categories'));
        }
        if ($request->has('award_tiers')) {
            KudosSetting::setVal('award_tiers', $request->input('award_tiers'));
        }

        return response()->json([
            'message' => 'تم تحديث قواعد وإعدادات جدار تقدير بنجاح!',
            'general_config' => KudosSetting::getVal('general_config', []),
            'post_categories' => KudosSetting::getVal('post_categories', []),
            'award_tiers' => KudosSetting::getVal('award_tiers', []),
        ]);
    }

    /**
     * Month-end routine: convert monthly spent engagement points into wallet points
     */
    public function convertMonthlyEngagement(Request $request): JsonResponse
    {
        $budget = KudosSetting::getVal('general_config')['monthly_engagement_budget'] ?? 50;

        // Reset all active users engagement balance and reset spent count
        User::query()->update([
            'engagement_points_balance' => $budget,
            'engagement_points_spent_month' => 0,
        ]);

        return response()->json([
            'message' => 'تم تحويل نقاط التفاعل وتجديد رصيد الشهر الجديد لكافة الموظفين بنجاح.',
        ]);
    }

    /**
     * Redeem points
     */
    public function redeem(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'tier' => 'required|string',
        ]);

        $tiers = KudosSetting::getVal('award_tiers', []);
        if (!isset($tiers[$validated['tier']])) {
            return response()->json(['message' => 'فئة المكافأة غير صالحة.'], 422);
        }

        $package = $tiers[$validated['tier']];

        // Check balance
        $generalConfig = KudosSetting::getVal('general_config', []);
        $totalEarned = Kudos::where('receiver_id', $user->id)->sum('points');
        $totalLikes = Kudos::where('receiver_id', $user->id)->sum('likes_count') * ($generalConfig['points_per_like'] ?? 4);
        $totalRedeemed = KudoRedemption::where('user_id', $user->id)->whereIn('status', ['pending', 'processed', 'paid'])->sum('points_spent');
        $available = ($totalEarned + $totalLikes) - $totalRedeemed;

        if ($available < $package['points']) {
            return response()->json([
                'message' => "رصيد النقاط غير كافٍ. لديك {$available} نقطة، وتتطلب هذه الجائزة {$package['points']} نقطة.",
            ], 422);
        }

        $redemption = KudoRedemption::create([
            'user_id' => $user->id,
            'tier' => $validated['tier'],
            'points_spent' => $package['points'],
            'cash_amount_syp' => $package['cash_amount'] ?? 0,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => "تم تسجيل طلب استبدال النقاط بنجاح! سيتم تحويل المكافأة لحساب مسير الرواتب.",
            'redemption' => $redemption,
        ], 201);
    }

    /**
     * Top Leaderboard / Ambassadors
     */
    public function leaderboard(): JsonResponse
    {
        $leaders = Kudos::selectRaw('receiver_id, sum(points) as total_points, count(*) as post_count')
            ->groupBy('receiver_id')
            ->orderByDesc('total_points')
            ->take(10)
            ->with(['receiver:id,name,email,avatar,employee_id,position_id', 'receiver.position:id,title'])
            ->get();

        return response()->json($leaders);
    }

    /**
     * Super Admin Overview: all users with engagement points & all kudos posts
     */
    public function adminOverview(Request $request): JsonResponse
    {
        if (!$request->user()->isSuperAdmin()) {
            abort(403, 'غير مصرح.');
        }

        $userAllowedMap = KudosSetting::getVal('user_allowed_categories', []);
        $users = User::select('id', 'name', 'employee_id', 'email', 'engagement_points_balance', 'engagement_points_spent_month', 'role_id')
            ->with('role:id,name,slug')
            ->orderBy('name')
            ->get()
            ->map(function ($u) use ($userAllowedMap) {
                $u->allowed_categories = $userAllowedMap[(string) $u->id] ?? null;
                return $u;
            });

        $posts = Kudos::with([
            'sender:id,name,employee_id',
            'receiver:id,name,employee_id',
        ])->latest()->take(200)->get();

        return response()->json([
            'users' => $users,
            'posts' => $posts,
        ]);
    }

    /**
     * Super Admin: update individual employee engagement points balance
     */
    public function updateUserPoints(Request $request, User $user): JsonResponse
    {
        if (!$request->user()->isSuperAdmin()) {
            abort(403, 'غير مصرح.');
        }

        $validated = $request->validate([
            'engagement_points_balance' => 'required|integer|min:0',
            'allowed_categories' => 'nullable|array',
            'allowed_categories.*' => 'string',
        ]);

        $user->update([
            'engagement_points_balance' => $validated['engagement_points_balance'],
        ]);

        if (array_key_exists('allowed_categories', $validated)) {
            $map = KudosSetting::getVal('user_allowed_categories', []);
            if ($validated['allowed_categories'] === null) {
                unset($map[(string) $user->id]);
            } else {
                $map[(string) $user->id] = array_values(array_unique($validated['allowed_categories']));
            }
            KudosSetting::setVal('user_allowed_categories', $map);
        }

        return response()->json([
            'message' => "تم تحديث رصيد النقاط والفئات المسموحة للموظف {$user->name} بنجاح.",
            'user' => $user->only(['id', 'name', 'engagement_points_balance']),
        ]);
    }

    /**
     * Super Admin: edit any kudos post
     */
    public function updatePost(Request $request, Kudos $kudo): JsonResponse
    {
        if (!$request->user()->isSuperAdmin()) {
            abort(403, 'غير مصرح.');
        }

        $validated = $request->validate([
            'category' => 'nullable|string|max:100',
            'points' => 'nullable|integer|min:0',
            'message' => 'nullable|string|min:2',
        ]);

        $kudo->update(array_filter($validated, fn($v) => $v !== null));

        return response()->json([
            'message' => 'تم تحديث المنشور بنجاح.',
            'post' => $kudo->load(['sender:id,name,employee_id', 'receiver:id,name,employee_id']),
        ]);
    }
}
