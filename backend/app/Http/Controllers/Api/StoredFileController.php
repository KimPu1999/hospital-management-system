<?php

namespace App\Http\Controllers\Api;

use App\Jobs\ScanStoredFile;
use App\Models\Branch;
use App\Models\Hospital;
use App\Models\StoredFile;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoredFileController
{
    private const ALLOWED_MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'text/plain', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];

    public function __construct(private readonly TenantContext $tenantContext) {}

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $data = $request->validate(['file' => ['required', 'file', 'max:'.(int) env('STORAGE_MAX_UPLOAD_KB', 51200)], 'category' => ['required', 'string', 'max:60'], 'classification' => ['sometimes', 'string', 'in:restricted,confidential,internal'], 'hospital_id' => ['nullable', 'uuid'], 'branch_id' => ['nullable', 'uuid'], 'resource_type' => ['nullable', 'string', 'max:80'], 'resource_id' => ['nullable', 'uuid']]);
        if (! empty($data['hospital_id']) && ! Hospital::where('tenant_id', $tenantId)->whereKey($data['hospital_id'])->exists()) return response()->json(['success' => false, 'message' => 'Hospital is outside the authorized tenant.', 'code' => 'RESOURCE_CONTEXT_FORBIDDEN'], 403);
        if (! empty($data['branch_id'])) {
            $branch = Branch::where('tenant_id', $tenantId)->whereKey($data['branch_id'])->first(['id', 'hospital_id']);
            if (! $branch) return response()->json(['success' => false, 'message' => 'Branch is outside the authorized tenant.', 'code' => 'RESOURCE_CONTEXT_FORBIDDEN'], 403);
            if (! empty($data['hospital_id']) && (string) $branch->hospital_id !== (string) $data['hospital_id']) return response()->json(['success' => false, 'message' => 'Branch is outside the authorized hospital.', 'code' => 'RESOURCE_CONTEXT_FORBIDDEN'], 403);
        }
        $file = $request->file('file');
        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) return response()->json(['success' => false, 'message' => 'File content type is not permitted.', 'code' => 'FILE_TYPE_NOT_ALLOWED'], 422);
        $fileId = (string) Str::uuid();
        $versionId = (string) Str::uuid();
        $categoryKey = trim((string) preg_replace('/[^A-Za-z0-9_.-]+/', '_', $data['category']), '._-') ?: 'uncategorized';
        $key = implode('/', [config('app.env', 'local'), 'tenant-'.$tenantId, $categoryKey, 'file-'.$fileId, 'version-'.$versionId]);
        $stream = fopen($file->getRealPath(), 'rb');
        try {
            Storage::disk('quarantine')->put($key, $stream);
        } finally {
            if (is_resource($stream)) fclose($stream);
        }
        $displayName = trim((string) preg_replace('/[^\\pL\\pN._ -]+/u', '_', basename($file->getClientOriginalName()))) ?: 'upload';
        $stored = DB::transaction(function () use ($tenantId, $data, $file, $mime, $fileId, $versionId, $key, $displayName): StoredFile {
            return StoredFile::create(['id' => $fileId, 'tenant_id' => $tenantId, 'hospital_id' => $data['hospital_id'] ?? null, 'branch_id' => $data['branch_id'] ?? null, 'uploaded_by' => optional(request()->user())->getAuthIdentifier(), 'disk' => 'quarantine', 'bucket' => config('filesystems.disks.quarantine.bucket'), 'object_key' => $key, 'original_filename' => $file->getClientOriginalName(), 'display_filename' => $displayName, 'mime_type' => $mime, 'extension' => strtolower((string) $file->getClientOriginalExtension()), 'size_bytes' => (int) $file->getSize(), 'sha256' => hash_file('sha256', $file->getRealPath()), 'object_version_id' => $versionId, 'category' => $data['category'], 'classification' => $data['classification'] ?? 'restricted', 'scan_status' => 'pending', 'storage_status' => 'quarantined', 'resource_type' => $data['resource_type'] ?? null, 'resource_id' => $data['resource_id'] ?? null]);
        });
        ScanStoredFile::dispatch($stored->id)->afterCommit();
        return response()->json(['success' => true, 'message' => 'File uploaded and queued for security scanning.', 'data' => ['id' => $stored->id, 'scan_status' => $stored->scan_status, 'storage_status' => $stored->storage_status], 'meta' => ['request_id' => $request->header('X-Request-ID')]], 202);
    }

    public function download(Request $request, string $id)
    {
        $stored = $this->authorized($request, $id, 'download');
        if ($stored instanceof JsonResponse) return $stored;
        if ($stored->scan_status !== 'clean' || $stored->storage_status !== 'available') return response()->json(['success' => false, 'message' => 'File is not available until security scanning is complete.', 'code' => 'FILE_NOT_AVAILABLE'], 409);
        $this->audit($request, $stored, 'download', true);
        $response = Storage::disk($stored->disk)->download($stored->object_key, $stored->display_filename, ['Content-Type' => $stored->mime_type]);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response;
    }

    public function preview(Request $request, string $id)
    {
        $stored = $this->authorized($request, $id, 'preview');
        if ($stored instanceof JsonResponse) return $stored;
        if ($stored->scan_status !== 'clean' || $stored->storage_status !== 'available') return response()->json(['success' => false, 'message' => 'File is not available until security scanning is complete.', 'code' => 'FILE_NOT_AVAILABLE'], 409);
        $this->audit($request, $stored, 'preview', true);
        $response = Storage::disk($stored->disk)->response($stored->object_key, $stored->display_filename, ['Content-Type' => $stored->mime_type, 'Content-Disposition' => 'inline; filename="'.addslashes($stored->display_filename).'"']);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response;
    }

    private function authorized(Request $request, string $id, string $action): StoredFile|JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $stored = StoredFile::query()->where('tenant_id', $tenantId)->find($id);
        if (! $stored) return response()->json(['success' => false, 'message' => 'File not found.', 'code' => 'FILE_NOT_FOUND'], 404);
        $hospitalId = $request->attributes->get('hospital_id');
        $branchId = $request->attributes->get('branch_id');
        if (($stored->hospital_id && (string) $stored->hospital_id !== (string) $hospitalId) || ($stored->branch_id && (string) $stored->branch_id !== (string) $branchId) || ! $this->canAccess($request, $stored)) {
            $this->audit($request, $stored, $action, false);
            return response()->json(['success' => false, 'message' => 'File access is not authorized for this context.', 'code' => 'FILE_ACCESS_FORBIDDEN'], 403);
        }
        return $stored;
    }

    private function canAccess(Request $request, StoredFile $stored): bool
    {
        $user = $request->user();
        if (! $user || ! $user->is_active || in_array($user->status ?? 'active', ['suspended', 'locked', 'deactivated'], true)) return false;
        if ((string) $stored->uploaded_by === (string) $user->getAuthIdentifier()) return true;
        $hospitalId = $request->attributes->get('hospital_id');
        $branchId = $request->attributes->get('branch_id');
        return DB::table('user_role_assignments as a')
            ->join('roles as r', 'r.id', '=', 'a.role_id')
            ->leftJoin('role_permissions as rp', 'rp.role_id', '=', 'r.id')
            ->leftJoin('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('a.user_id', $user->getAuthIdentifier())
            ->where(function ($query) use ($stored): void { $query->whereNull('a.tenant_id')->orWhere('a.tenant_id', $stored->tenant_id); })
            ->where(function ($query) use ($stored, $hospitalId): void {
                if ($stored->hospital_id) $query->whereNull('a.hospital_id')->orWhere('a.hospital_id', $stored->hospital_id);
                else $query->whereNull('a.hospital_id');
                if ($hospitalId && $stored->hospital_id && (string) $stored->hospital_id !== (string) $hospitalId) $query->whereRaw('1 = 0');
            })
            ->where(function ($query) use ($stored, $branchId): void {
                if ($stored->branch_id) $query->whereNull('a.branch_id')->orWhere('a.branch_id', $stored->branch_id);
                else $query->whereNull('a.branch_id');
                if ($branchId && $stored->branch_id && (string) $stored->branch_id !== (string) $branchId) $query->whereRaw('1 = 0');
            })
            ->where(function ($query): void { $query->whereIn('r.name', ['platform_administrator', 'organization_administrator', 'hospital_administrator', 'branch_administrator', 'auditor'])->orWhereIn('p.name', ['files.read', 'documents.read', 'medical_documents.read']); })
            ->exists();
    }

    private function audit(Request $request, StoredFile $stored, string $action, bool $authorized): void
    {
        DB::table('file_access_audits')->insert(['id' => (string) Str::uuid(), 'tenant_id' => $stored->tenant_id, 'file_id' => $stored->id, 'actor_id' => optional($request->user())->getAuthIdentifier(), 'action' => $action, 'authorization_outcome' => $authorized ? 'allowed' : 'denied', 'correlation_id' => $request->header('X-Request-ID'), 'created_at' => now()]);
    }

    private function contextRequired(Request $request): JsonResponse { return response()->json(['success' => false, 'message' => 'Authorized tenant context is required.', 'code' => 'TENANT_CONTEXT_REQUIRED', 'meta' => ['request_id' => $request->header('X-Request-ID')]], 403); }
}
