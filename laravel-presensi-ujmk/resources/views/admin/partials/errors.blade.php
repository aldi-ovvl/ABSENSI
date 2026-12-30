@if ($errors->any())
    <div class="ujmk-alert" role="alert">
        <strong>Periksa kembali data yang dimasukkan:</strong>
        <ul class="mb-0 mt-1 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
