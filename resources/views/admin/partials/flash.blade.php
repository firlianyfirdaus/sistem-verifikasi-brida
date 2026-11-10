@if (session('success'))
    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3">
        <p class="text-sm font-medium text-green-700">{{ session('success') }}</p>
    </div>
@endif

@if (session('error'))
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3">
        <p class="text-sm font-medium text-red-700">{{ session('error') }}</p>
    </div>
@endif

@if ($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3">
        <p class="text-sm font-semibold text-red-700">Terdapat kesalahan pada input:</p>
        <ul class="mt-1 list-inside list-disc text-sm text-red-600">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
