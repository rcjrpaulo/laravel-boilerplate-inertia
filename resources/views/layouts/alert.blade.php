@if(session()->has('error'))
    <div class="mb-3 rounded-lg px-4 py-3 text-center font-bold uppercase ring-1 ring-inset bg-red-50 text-red-800 ring-red-200" role="alert">
        {{ session()->get('error') }}
    </div>
@endif

@if(session()->has('success'))
    <div class="mb-3 rounded-lg px-4 py-3 text-center font-bold uppercase ring-1 ring-inset bg-green-50 text-green-800 ring-green-200" role="alert">
        {{ session()->get('success') }}
    </div>
@endif

@if(session()->has('warning'))
    <div class="mb-3 rounded-lg px-4 py-3 text-center font-bold uppercase ring-1 ring-inset bg-amber-50 text-amber-800 ring-amber-200" role="alert">
        {{ session()->get('warning') }}
    </div>
@endif

@if(! empty($errors) && is_array($errors))
    @foreach($errors as $error)
        <div class="mb-3 rounded-lg px-4 py-3 ring-1 ring-inset bg-red-50 text-red-800 ring-red-200">{{ $error }}</div>
    @endforeach
@endif
