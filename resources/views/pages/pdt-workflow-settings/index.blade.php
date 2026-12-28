@extends('layouts.app',['activePage'=>'pdt_workflow_settings','titlePage'=>__('PDT Workflow Settings')])
@section('order-header')<span>PDT Workflow Settings</span>@endsection
@section('back-btn')<a class="home-btn-color" href="{{ route('pdt.design-settings.index') }}">BACK</a>@endsection
@section('back-btn-Mobile')<a class="home-btn-color" href="{{ route('pdt.design-settings.index') }}">BACK</a>@endsection
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/pdt-workflow-settings.css') }}?v=1">
<main class="pw-page"><header><h1>Project tasks & designer assignment</h1><p>Choose where sales design requests create project tasks. Customer inquiries do not create tasks.</p></header>
@if(session('status'))<p class="pw-notice" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div class="pw-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@include('pages.pdt-workflow-settings.partials.form')</main>
<script src="{{ asset('assets/js/pdt-workflow-settings.js') }}?v=1" defer></script>@endsection
