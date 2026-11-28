<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\BulkUserApprovalRequest;
use App\Http\Requests\Users\RejectUserRequest;
use App\Http\Requests\Users\UserApprovalIndexRequest;
use App\Models\User;
use App\Services\Users\UserApprovalService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserApprovalController extends Controller
{
    public function __construct(private readonly UserApprovalService $approvals) {}

    public function index(UserApprovalIndexRequest $request): Response
    {
        $status = $request->validated('status', 'pending');
        $users = $this->approvals->paginate($status);

        return Inertia::render('Users/UserApproval', [
            'users' => $users,
            'currentStatus' => $status,
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        $this->approvals->approve($user);

        return back()->with('success', "User {$user->name} has been approved.");
    }

    public function reject(RejectUserRequest $request, User $user): RedirectResponse
    {
        $this->approvals->reject($user, $request->validated('rejection_reason'));

        return back()->with('success', "User {$user->name} has been rejected.");
    }

    public function deactivate(User $user): RedirectResponse
    {
        $this->approvals->deactivate($user);

        return back()->with('success', "User {$user->name} has been deactivated.");
    }

    public function activate(User $user): RedirectResponse
    {
        $this->approvals->activate($user);

        return back()->with('success', "User {$user->name} has been activated.");
    }

    public function bulkApprove(BulkUserApprovalRequest $request): RedirectResponse
    {
        $this->approvals->bulkApprove($request->validated('ids'));

        return back()->with('success', 'Selected users have been approved.');
    }

    public function bulkReject(BulkUserApprovalRequest $request): RedirectResponse
    {
        $this->approvals->bulkReject($request->validated('ids'));

        return back()->with('success', 'Selected users have been rejected.');
    }
}
