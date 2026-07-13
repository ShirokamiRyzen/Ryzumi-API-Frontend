@extends('layouts.app')

@section('content')
    <livewire:auth.reset-password :token="$token" :email="$email" />
@endsection
