{{-- Opsi <select> kategori dua tingkat. Variabel: $categories (akar + children), $selected --}}
@foreach ($categories as $root)
    <option value="{{ $root->id }}" @selected((string) $selected === (string) $root->id)>{{ $root->name }}</option>
    @foreach ($root->children as $child)
        <option value="{{ $child->id }}" @selected((string) $selected === (string) $child->id)>&nbsp;&nbsp;└ {{ $child->name }}</option>
    @endforeach
@endforeach
