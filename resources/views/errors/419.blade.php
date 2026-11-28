@extends('errors.layout')

@section('code', '419')
@section('title', __('Сессия истекла'))
@section('message', __('Страница была открыта слишком долго. Обновите её и повторите действие.'))
@section('actions')
    <a href="{{ url()->previous() }}" class="inline-flex items-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">{{ __('Вернуться назад') }}</a>
    <a href="{{ url('/') }}" class="inline-flex items-center rounded-lg border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">{{ __('На главную') }}</a>
@endsection
