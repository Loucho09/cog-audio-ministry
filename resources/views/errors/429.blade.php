@extends('errors.layout')

@section('status', '429')
@section('label', 'Too many requests')
@section('heading', 'Slow down')
@section('message', 'Too many tries. Please wait a minute and try again.')
