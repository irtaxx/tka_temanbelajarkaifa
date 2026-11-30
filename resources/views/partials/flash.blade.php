@if(session('ok'))
    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800" role="status">{{ session('ok') }}</div>
@endif
@if(session('warn'))
    <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm font-medium text-yellow-900" role="alert">{{ session('warn') }}</div>
@endif
@if(session('import_errors'))
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
        <div class="mb-1 font-semibold">Baris yang bermasalah:</div>
        <ul class="max-h-60 list-disc overflow-y-auto pl-5">
            @foreach(session('import_errors') as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
@endif
@if($errors->any() && ! isset($hideErrorSummary))
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
        Ada isian yang perlu diperbaiki:
        <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
