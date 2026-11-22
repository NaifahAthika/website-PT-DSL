{{-- Layout publik (customer & pegawai). Halaman dengan hero foto memakai @section('transparent_header', true). --}}
@php($transparentHeader = View::hasSection('transparent_header'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen">
    @include('partials.navbar', ['transparentHeader' => $transparentHeader])

    <main id="main" @class(['pt-[72px]' => ! $transparentHeader])>
        @yield('content')
    </main>

    @include('partials.footer')

    <button type="button" data-back-to-top aria-label="Kembali ke atas"
            class="back-to-top fixed right-5 bottom-5 z-40 flex size-12 cursor-pointer items-center justify-center rounded-full bg-navy-800 text-white shadow-lg shadow-navy-900/30 transition duration-300 hover:-translate-y-1 hover:bg-navy-700">
        <x-icon name="arrow-up" class="size-5" />
    </button>
</body>
</html>
