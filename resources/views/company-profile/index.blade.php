@extends('layouts.app')

@section('transparent_header', true)

@section('content')
    @include('company-profile.sections.hero')
    @include('company-profile.sections.overview')
    @include('company-profile.sections.services')
    @include('company-profile.sections.flow')
    @include('company-profile.sections.organization')
@endsection
