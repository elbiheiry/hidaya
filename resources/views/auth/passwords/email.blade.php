@extends('layouts.app')
@section('content')

<div class="wrapper wrapper-login">
    <div class="flash-message">

    </div>
    <div class="container container-login animated fadeIn">
        @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
        @endif
        @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
        @endif
        <h3 class="text-center">إعادة تعيين كلمة المرور</h3>
        <form class="" method="POST" action="{{ route('password.email') }}">
            {{ csrf_field() }}
            <div class="login-form">
                <div class="form-group form-floating-label {{ $errors->has('email') ? ' has-error' : '' }}">
                    <label for="username" class="">البريد الالكتروني</label>
                    <input id="email" type="text" class="form-control input-border-bottom" name="email"  value="{{ old('email') }}" required autofocus>
                    @if ($errors->has('email'))<span class="help-block"><strong>{{ $errors->first('email') }}</strong></span>@endif
                </div>



                <div class="form-action mb-3">
                    <button type="submit" class="btn btn-primary btn-rounded btn-login"> ارسال</button>
                    {{-- <a class="btn btn-primary btn-rounded btn-login" href="{{ url('/login') }}">Login</a> --}}
                </div>
            </div>
        </form>
    </div>

</div>
@endsection
