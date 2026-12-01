@extends('errors.layout')
@section('title', 'Not allowed')
@section('code', '403')
@section('heading', 'You do not have access to this page')
@section('message')
    {{ $exception->getMessage() ?: 'Your access level does not include this. Ask a provider or coordinator for this participant if you need it.' }}
@endsection
