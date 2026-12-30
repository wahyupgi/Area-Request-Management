<?php

namespace App\Features\Memo\Repositories;

use App\Models\Memo;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class MemoRepository
{
    public function listForUser(User $user, ?string $status = null, int $perPage = 15): LengthAwarePaginator
    {
        return Memo::query()
            ->select(['id', 'code', 'template_id', 'branch_id', 'title', 'status', 'created_at', 'updated_at'])
            ->with(['template:id,name', 'branch:id,name'])
            ->forUser($user)
            ->filterByStatus($status)
            ->orderByDesc('updated_at')
            ->paginate($perPage)
            ->appends(['status' => $status]);
    }

    public function listForApprovalInbox(User $user, int $perPage = 12): LengthAwarePaginator
    {
        return Memo::query()
            ->select(['id', 'code', 'template_id', 'branch_id', 'created_by', 'title', 'status', 'submitted_at', 'created_at', 'updated_at'])
            ->with([
                'template:id,name',
                'branch:id,name',
                'creator:id,name',
            ])
            ->where('area_manager_id', $user->id)
            ->whereIn('status', [
                Memo::STATUS_SUBMITTED,
                Memo::STATUS_APPROVED,
                Memo::STATUS_REJECTED,
            ])
            ->orderByDesc('updated_at')
            ->paginate($perPage);
    }

    public function baseQueryForUser(User $user): Builder
    {
        return Memo::with([
            'template:id,name',
            'branch:id,name',
            'areaManager:id,name',
            'latestApproval:id,memo_approvals.memo_id,action,signed_at',
            'attachments:id,memo_id',
        ])->forUser($user);
    }
}
