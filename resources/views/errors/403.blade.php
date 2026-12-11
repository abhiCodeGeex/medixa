@extends('errors.layout')
@section('title', 'Not allowed')
@section('code', '403')
@section('heading', 'You do not have access to this page')
@section('message')
    {{ $exception->getMessage() ?: 'Your role does not include this. Ask the owner (provider or coordinator) of this patient if you need it.' }}
@endsection
