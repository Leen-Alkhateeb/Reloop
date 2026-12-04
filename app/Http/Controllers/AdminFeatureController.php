<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CommunityReport;
use App\Models\Product;
use App\Models\Reward;
use App\Models\Submission;
use App\Models\User;
use App\Models\SaleFinancialRecord;
use App\Models\Message;
use Illuminate\Support\Facades\DB;
use App\Services\AdminInspectionReviewService;
use Illuminate\Http\Request;

class AdminFeatureController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard');
    }

    public function users()
    {
        return view('admin.users');
    }

    public function updateUserRole(Request $r, User $user)
    {
        $d = $r->validate(['role' => 'required|in:user,admin,technician']);
        $before = $user->role;
        $user->update(['role' => $d['role']]);
        $this->audit('user.role.changed', $user, ['before' => $before, 'after' => $d['role']]);

        return back()->with('status', __('admin.user_role_updated'));
    }

    public function updateUserActive(Request $r, User $user)
    {
        $d = $r->validate(['is_active' => 'required|boolean']);
        $user->update(['is_active' => $d['is_active']]);
        $this->audit('user.active.changed', $user, ['is_active' => $d['is_active']]);

        return back()->with('status', __('admin.account_status_updated'));
    }

    public function inspections()
    {
        return view('admin.inspections');
    }

    public function reviewInspection(Request $r, Submission $submission, AdminInspectionReviewService $reviewService)
    {
        $d = $r->validate(['status' => 'required|in:pending_admin,approved,rejected', 'brand' => 'nullable|string|max:100', 'model' => 'nullable|string|max:100', 'device_type' => 'nullable|string|max:100', 'condition' => 'required|in:working,damaged,broken,unknown', 'estimated_value' => 'nullable|numeric|min:0', 'notes' => 'nullable|string|max:4000']);
        $reviewService->review($r->user(), $submission, $d);

        return back()->with('status', __('admin.inspection_reviewed'));
    }

    public function orders()
    {
        return view('admin.orders');
    }

    public function communitySafety()
    {
        return view('admin.community-safety', [
            'rate' => (float) DB::table('platform_settings')->where('key','commission_rate')->value('value'),
            'commissions' => SaleFinancialRecord::with(['seller','order.product'])->latest('completed_at')->paginate(15,['*'],'commissions_page'),
            'violations' => Message::violations()->with(['sender','conversation'])->latest()->paginate(15,['*'],'violations_page'),
        ]);
    }

    public function updateCommission(Request $request)
    {
        $data=$request->validate(['commission_rate'=>'required|numeric|between:0,50']);
        DB::table('platform_settings')->updateOrInsert(['key'=>'commission_rate'],['value'=>(string)$data['commission_rate'],'updated_at'=>now(),'created_at'=>now()]);
        $this->audit('platform.commission.updated', auth()->user(), $data);
        $message = __('admin.commission_rate_updated');
        return $request->expectsJson() ? response()->json(['message'=>$message,'rate'=>(float)$data['commission_rate']]) : back()->with('status',$message);
    }

    public function banViolationUser(Message $violation)
    {
        abort_unless($violation->is_violation, 404);
        $violation->sender()->update(['is_active'=>false]);
        $this->audit('user.banned.for_chat_violation',$violation->sender,['violation_id'=>$violation->id]);
        $message = __('admin.user_banned');
        return request()->expectsJson() ? response()->json(['message'=>$message,'user_id'=>$violation->sender_id]) : back()->with('status',$message);
    }

    public function products()
    {
        return view('admin.products');
    }

    public function productStatus(Request $r, Product $product)
    {
        $d = $r->validate(['status' => 'required|in:draft,available,sold_out']);
        $product->update(['status' => $d['status'], 'stock' => $d['status'] === 'available' ? ($product->stock ?: 1) : $product->stock]);
        $this->audit('listing.status.changed', $product, $d);

        return back()->with('status', __('admin.listing_status_updated'));
    }

    public function rewards()
    {
        return view('admin.rewards');
    }

    public function reports()
    {
        return view('admin.reports');
    }

    public function reportUpdate(Request $request, CommunityReport $report)
    {
        $data = $request->validate(['status' => 'required|in:open,resolved,dismissed']);
        $before = $report->status;
        $report->update($data);
        $this->audit('community.report.status.changed', $report, ['before' => $before, 'after' => $data['status']]);

        return back()->with('status', __('admin.report_status_updated'));
    }

    public function rewardStore(Request $r)
    {
        $d = $r->validate(['name' => 'required|max:255', 'name_ar' => 'nullable|string|max:255', 'description' => 'nullable|max:2000', 'description_ar' => 'nullable|string|max:2000', 'points_cost' => 'required|integer|min:1', 'stock' => 'nullable|integer|min:0', 'is_active' => 'boolean']);
        $reward = Reward::create([...$d, 'is_active' => $r->boolean('is_active')]);
        $this->audit('reward.created', $reward, $d);

        return back()->with('status', __('admin.reward_saved'));
    }

    private function audit(string $action, $subject, array $changes): void
    {
        AuditLog::create(['actor_id' => auth()->id(), 'action' => $action, 'subject_type' => $subject::class, 'subject_id' => $subject->id, 'changes' => $changes, 'ip_address' => request()->ip()]);
    }
}
