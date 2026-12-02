<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Notice;
use App\Models\NoticeCategory;
use App\Models\NoticeAttachment;
use App\Models\NoticeRead;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class NoticeBoardController extends Controller
{
    /**
     * Display the Digital Notice Board listing with filters and search
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $tab = $request->get('tab', 'valid'); // valid, urgent, expired, pending, draft, all
        $search = trim($request->get('search', ''));
        $categoryId = $request->get('category_id');
        $priority = $request->get('priority');
        $department = $request->get('department');

        $query = Notice::with(['category', 'author', 'attachments', 'reads']);

        // Tab Filtering
        if ($tab === 'valid') {
            $query->published()->valid();
        } elseif ($tab === 'urgent') {
            $query->published()->valid()->whereIn('priority', ['urjente', 'kritiku']);
        } elseif ($tab === 'expired') {
            $query->published()->expired();
        } elseif ($tab === 'pending') {
            // Only leadership can see all pending, normal users see only their own pending
            if ($user->isSuperAdmin() || $user->isAdmin()) {
                $query->where('status', 'hein_aprovasaun');
            } else {
                $query->where('status', 'hein_aprovasaun')->where('user_id', $user->id);
            }
        } elseif ($tab === 'draft') {
            $query->where('status', 'rascunhu')->where('user_id', $user->id);
        } else {
            // All published
            $query->published();
        }

        // Category filter
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        // Priority filter
        if ($priority) {
            $query->where('priority', $priority);
        }

        // Department filter
        if ($department) {
            $query->where('author_department', $department);
        }

        // Search
        if ($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('summary', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%")
                  ->orWhere('author_name', 'like', "%{$search}%");
            });
        }

        // Order: Critical/Urgent first, then newest published
        $notices = $query->orderByRaw("CASE 
                WHEN priority = 'kritiku' THEN 1 
                WHEN priority = 'urjente' THEN 2 
                WHEN priority = 'importante' THEN 3 
                ELSE 4 END")
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        // Statistics
        $totalValid = Notice::published()->valid()->count();
        $totalUrgent = Notice::published()->valid()->whereIn('priority', ['urjente', 'kritiku'])->count();
        $totalExpired = Notice::published()->expired()->count();
        $pendingCount = Notice::where('status', 'hein_aprovasaun')->count();

        // Unread count for current user
        $readNoticeIds = NoticeRead::where('user_id', $user->id)->pluck('notice_id');
        $unreadCount = Notice::published()->valid()->whereNotIn('id', $readNoticeIds)->count();

        $categories = NoticeCategory::where('is_active', true)->orderBy('name')->get();
        $departments = Notice::whereNotNull('author_department')->distinct()->pluck('author_department');

        // Check if user can create notices
        $canCreate = $user->isSuperAdmin() || $user->isAdmin() || in_array($user->role?->name, ['admin', 'superadmin']);

        return view('notices.index', compact(
            'notices', 'categories', 'departments', 'tab', 'search', 'categoryId', 'priority', 
            'department', 'totalValid', 'totalUrgent', 'totalExpired', 'pendingCount', 'unreadCount', 'canCreate'
        ));
    }

    /**
     * Show detailed view of a single notice
     */
    public function show($id)
    {
        $user = auth()->user();
        $notice = Notice::with(['category', 'author', 'approver', 'attachments'])->findOrFail($id);

        // Security check for draft / pending
        if ($notice->status !== 'publikadu') {
            if ($notice->user_id !== $user->id && !$user->isSuperAdmin() && !$user->isAdmin()) {
                abort(403, 'Informasaun ida-ne\'e seidauk publika ba públiku.');
            }
        }

        // Increment view count
        $notice->increment('views_count');

        // Record user read
        NoticeRead::firstOrCreate([
            'notice_id' => $notice->id,
            'user_id' => $user->id,
        ], [
            'read_at' => now(),
        ]);

        // Related notices from the same category
        $relatedNotices = Notice::published()->valid()
            ->where('id', '!=', $notice->id)
            ->where('category_id', $notice->category_id)
            ->latest('published_at')
            ->limit(4)
            ->get();

        $canEdit = ($notice->user_id === $user->id) || $user->isSuperAdmin() || $user->isAdmin();
        $canApprove = ($notice->status === 'hein_aprovasaun') && ($user->isSuperAdmin() || $user->isAdmin());

        return view('notices.show', compact('notice', 'relatedNotices', 'canEdit', 'canApprove'));
    }

    /**
     * Show form to create new notice
     */
    public function create()
    {
        $user = auth()->user();
        $categories = NoticeCategory::where('is_active', true)->orderBy('name')->get();

        return view('notices.create', compact('categories', 'user'));
    }

    /**
     * Store newly created notice
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:notice_categories,id',
            'priority' => 'required|in:normal,importante,urjente,kritiku',
            'content' => 'required|string',
            'summary' => 'nullable|string|max:500',
            'published_at' => 'required|date',
            'valid_from' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'status' => 'required|in:publikadu,rascunhu,hein_aprovasaun',
            'featured_image' => 'nullable|image|max:5120',
            'attachments.*' => 'nullable|file|max:25600',
        ]);

        DB::beginTransaction();
        try {
            $status = $request->status;
            $approvedBy = null;
            $approvedAt = null;

            // Direct publish authorized for Superadmin / Admin / Leadership
            $isLeadership = $user->isSuperAdmin() || $user->isAdmin() || str_contains(strtolower($user->position ?? ''), 'diretór');

            if ($status === 'publikadu') {
                if ($isLeadership) {
                    $approvedBy = $user->id;
                    $approvedAt = now();
                } else {
                    $status = 'hein_aprovasaun';
                }
            }

            $featuredImagePath = null;
            if ($request->hasFile('featured_image')) {
                $featuredImagePath = $request->file('featured_image')->store('notice_images', 'public');
            }

            $slug = Str::slug($request->title) . '-' . Str::random(6);

            $notice = Notice::create([
                'category_id' => $request->category_id,
                'user_id' => $user->id,
                'title' => $request->title,
                'slug' => $slug,
                'summary' => $request->summary ?: Str::limit(strip_tags($request->content), 180),
                'content' => $request->content,
                'priority' => $request->priority,
                'status' => $status,
                'author_name' => $user->name,
                'author_position' => $user->position ?: 'Funsionáriu DNPCC',
                'author_department' => $user->department ?: 'Diresaun Nasionál Prevensaun Konflitus',
                'featured_image' => $featuredImagePath,
                'published_at' => $request->published_at,
                'valid_from' => $request->valid_from,
                'valid_until' => $request->valid_until,
                'approved_by' => $approvedBy,
                'approved_at' => $approvedAt,
            ]);

            // Save multiple attachments
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $stored = $file->store('notice_attachments', 'public');
                    NoticeAttachment::create([
                        'notice_id' => $notice->id,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $stored,
                        'file_type' => strtolower($file->getClientOriginalExtension()),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }

            AuditService::log('Kria Anúnsiu', 'Notice', $notice->id, null, [
                'title' => $notice->title,
                'status' => $notice->status,
                'priority' => $notice->priority,
            ], "Publika/kria anúnsiu foun '{$notice->title}'");

            DB::commit();

            $msg = ($notice->status === 'hein_aprovasaun') 
                ? 'Anúnsiu submete ona ho susesu no hein hela aprovasaun husi Lideransa.'
                : 'Anúnsiu publika ona ho susesu!';

            return redirect()->route('notices.show', $notice->id)->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Erro durante salva anúnsiu: ' . $e->getMessage());
        }
    }

    /**
     * Show form to edit existing notice
     */
    public function edit($id)
    {
        $user = auth()->user();
        $notice = Notice::with('attachments')->findOrFail($id);

        if ($notice->user_id !== $user->id && !$user->isSuperAdmin() && !$user->isAdmin()) {
            abort(403, 'Ita-boot la iha autorizasaun atu hadia anúnsiu ida-ne\'e.');
        }

        $categories = NoticeCategory::where('is_active', true)->orderBy('name')->get();

        return view('notices.edit', compact('notice', 'categories', 'user'));
    }

    /**
     * Update existing notice
     */
    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $notice = Notice::findOrFail($id);

        if ($notice->user_id !== $user->id && !$user->isSuperAdmin() && !$user->isAdmin()) {
            abort(403, 'Ita-boot la iha autorizasaun.');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:notice_categories,id',
            'priority' => 'required|in:normal,importante,urjente,kritiku',
            'content' => 'required|string',
            'summary' => 'nullable|string|max:500',
            'published_at' => 'required|date',
            'valid_from' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'status' => 'required|in:publikadu,rascunhu,hein_aprovasaun,arkivadu',
            'featured_image' => 'nullable|image|max:5120',
            'attachments.*' => 'nullable|file|max:25600',
        ]);

        DB::beginTransaction();
        try {
            $status = $request->status;

            if ($request->hasFile('featured_image')) {
                $notice->featured_image = $request->file('featured_image')->store('notice_images', 'public');
            }

            $notice->update([
                'category_id' => $request->category_id,
                'title' => $request->title,
                'summary' => $request->summary ?: Str::limit(strip_tags($request->content), 180),
                'content' => $request->content,
                'priority' => $request->priority,
                'status' => $status,
                'published_at' => $request->published_at,
                'valid_from' => $request->valid_from,
                'valid_until' => $request->valid_until,
            ]);

            // Save new attachments
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $stored = $file->store('notice_attachments', 'public');
                    NoticeAttachment::create([
                        'notice_id' => $notice->id,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $stored,
                        'file_type' => strtolower($file->getClientOriginalExtension()),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }

            AuditService::log('Hadia Anúnsiu', 'Notice', $notice->id, null, [
                'title' => $notice->title,
                'status' => $notice->status,
            ], "Hadia dadus anúnsiu '{$notice->title}'");

            DB::commit();

            return redirect()->route('notices.show', $notice->id)->with('success', 'Anúnsiu atualiza ona ho susesu!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Erro durante atualiza anúnsiu: ' . $e->getMessage());
        }
    }

    /**
     * Delete notice
     */
    public function destroy($id)
    {
        $user = auth()->user();
        $notice = Notice::findOrFail($id);

        if ($notice->user_id !== $user->id && !$user->isSuperAdmin() && !$user->isAdmin()) {
            abort(403, 'Ita-boot la iha autorizasaun atu hamoos anúnsiu ne\'e.');
        }

        $noticeTitle = $notice->title;
        $notice->delete();

        AuditService::log('Hamoos Anúnsiu', 'Notice', $id, null, [], "Hamoos anúnsiu '{$noticeTitle}'");

        return redirect()->route('notices.index')->with('success', "Anúnsiu '{$noticeTitle}' hamoos ona.");
    }

    /**
     * Approve pending notice (Leadership & Admin)
     */
    public function approve(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && !$user->isAdmin()) {
            abort(403, 'Ita-boot la iha autorizasaun atu aprova anúnsiu.');
        }

        $notice = Notice::findOrFail($id);
        $notice->update([
            'status' => 'publikadu',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'published_at' => $notice->published_at ?: now(),
        ]);

        AuditService::log('Aprova Anúnsiu', 'Notice', $notice->id, null, [], "Aprova publikasaun anúnsiu '{$notice->title}'");

        return back()->with('success', "Anúnsiu '{$notice->title}' aprova ona no publika ba públiku!");
    }

    /**
     * Download or preview notice attachment
     */
    public function downloadAttachment($attachmentId, Request $request)
    {
        $attachment = NoticeAttachment::with('notice')->findOrFail($attachmentId);
        $notice = $attachment->notice;

        // Security check
        if ($notice->status !== 'publikadu') {
            $user = auth()->user();
            if (!$user || ($notice->user_id !== $user->id && !$user->isSuperAdmin() && !$user->isAdmin())) {
                abort(403, 'Ita-boot la iha autorizasaun atu asesu arkivu ne\'e.');
            }
        }

        if (Storage::disk('public')->exists($attachment->file_path)) {
            $path = Storage::disk('public')->path($attachment->file_path);
        } elseif (Storage::disk('local')->exists($attachment->file_path)) {
            $path = Storage::disk('local')->path($attachment->file_path);
        } else {
            abort(404, 'Arkivu la hetan iha servidór.');
        }

        $disposition = $request->get('preview') ? 'inline' : 'attachment';

        return response()->file($path, [
            'Content-Disposition' => "{$disposition}; filename=\"{$attachment->file_name}\"",
        ]);
    }
}
