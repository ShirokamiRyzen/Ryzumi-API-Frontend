@extends('layouts.dashboard')

@section('content')
    <livewire:dashboards.services.index :tag="$tag" />
@endsection
