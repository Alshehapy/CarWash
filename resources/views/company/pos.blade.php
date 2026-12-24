@extends('layouts.pos')

@section('title', 'نقطة البيع')

@section('content')
    @if ($branch)
        @livewire('pos.terminal', ['branchId' => $branch->id], key('pos-'.$branch->id))
    @else
        <x-empty title="لا يوجد فرع متاح" description="أنشئ فرعاً تشغيلياً أو امنح المستخدم صلاحية الوصول لأحد الفروع." icon="store" />
    @endif
@endsection