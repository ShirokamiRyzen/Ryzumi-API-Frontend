@extends('layouts.dashboard')

@section('content')
    <livewire:dashboards.users.edit :user="$user" />
@endsection
