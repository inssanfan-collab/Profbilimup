@extends('errors.layout')

@php
    $inviteExpired = request()->routeIs('invite.accept');
    $signedLinkBroken = $exception instanceof \Illuminate\Routing\Exceptions\InvalidSignatureException;
@endphp

@section('code', '403')

@if ($inviteExpired)
    @section('title', __('Ссылка-приглашение недействительна'))
    @section('message', __('Срок действия ссылки истёк или она была скопирована не полностью. Попросите администратора учебного центра прислать новую ссылку — она действует 14 дней.'))
@elseif ($signedLinkBroken)
    @section('title', __('Ссылка недействительна'))
    @section('message', __('Срок действия ссылки истёк или она была скопирована не полностью. Запросите новую ссылку.'))
@else
    @section('title', __('Доступ запрещён'))
    @section('message', __('У вас нет прав для просмотра этой страницы. Если вы считаете, что это ошибка, обратитесь к администратору учебного центра.'))
@endif
