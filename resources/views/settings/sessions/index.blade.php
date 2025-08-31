@extends('layouts.app')
@section('title', 'إدارة الجلسات')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        <i class="fas fa-users-cog"></i>
                        إدارة الجلسات النشطة
                    </h3>
                    <div>
                        <span class="badge badge-info">
                            إجمالي الجلسات: {{ $sessions->count() }}
                        </span>
                        <span class="badge badge-success">
                            النشطة: {{ $sessions->where('is_active', true)->count() }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    @if($sessions->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>معرف الجلسة</th>
                                        <th>المستخدم</th>
                                        <th>عنوان IP</th>
                                        <th>المتصفح</th>
                                        <th>آخر نشاط</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sessions as $session)
                                        <tr class="{{ $session->is_current ? 'table-warning' : '' }}">
                                            <td>
                                                <code>{{ substr($session->id, 0, 8) }}...</code>
                                                @if($session->is_current)
                                                    <span class="badge badge-warning">الحالية</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($session->user_id)
                                                    <i class="fas fa-user"></i>
                                                    {{ $session->username ?? 'مستخدم #' . $session->user_id }}
                                                @else
                                                    <i class="fas fa-user-slash text-muted"></i>
                                                    غير مسجل الدخول
                                                @endif
                                            </td>
                                            <td>{{ $session->ip_address }}</td>
                                            <td>
                                                <small>{{ substr($session->user_agent, 0, 50) }}...</small>
                                            </td>
                                            <td>{{ $session->last_activity_formatted }}</td>
                                            <td>
                                                @if($session->is_active)
                                                    <span class="badge badge-success">نشطة</span>
                                                @else
                                                    <span class="badge badge-secondary">منتهية</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if(!$session->is_current)
                                                    <form method="POST" action="{{ route('settings.sessions.destroy', $session->id) }}" 
                                                          style="display: inline-block;"
                                                          onsubmit="return confirm('هل أنت متأكد من حذف هذه الجلسة؟')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger">
                                                            <i class="fas fa-trash"></i>
                                                            حذف
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-muted">الجلسة الحالية</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-users-slash fa-3x text-muted mb-3"></i>
                            <p class="text-muted">لا توجد جلسات نشطة</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection