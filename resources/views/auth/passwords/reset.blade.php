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

            <h3 class="text-center">إعادة تعيين كلمة المرور</h3>
            <form class="form-horizontal" method="POST" action="{{ route('password.update') }}">
                {{ csrf_field() }}

                <input type="hidden" name="token" value="{{ $token }}">

                <div class="form-group{{ $errors->has('phone') ? ' has-error' : '' }}" style="display:none">
                    <label for="phone" class="">رقم الهاتف</label>
                    <div class="col-md-6">
                        <input id="phone" type="phone" class="form-control" name="phone" value="{{ $phone }}" required>

                        @if ($errors->has('phone'))
                        <span class="help-block">
                            <strong>{{ $errors->first('phone') }}</strong>
                        </span>
                        @endif
                    </div>
                </div>
                <div class="login-form">

                    <div class="form-group form-floating-label {{ $errors->has('password') ? ' has-error' : '' }}">
                        <input id="password" type="password" class="form-control input-border-bottom" name="password" required autofocus>
                        <label for="password" class="placeholder">كلمة المرور <span class="glyphicon glyphicon-info-sign" title="الرقم السري يجب ان يكون على الاقل 6 احرف و يحتوي على حرف و رقم"></span> </label>
                        @if ($errors->has('password'))
                        <span class="error">{{ $errors->first('password') }}</span>
                        @endif
                    </div>


                    <div class="form-group form-floating-label{{ $errors->has('password_confirmation') ? ' has-error' : '' }}">
                        <input id="password-confirm" type="password" class="form-control input-border-bottom" name="password_confirmation" required autofocus>
                        <label for="password-confirm" class="placeholder">تأكيد كلمة المرور</label>
                        @if ($errors->has('password_confirmation'))
                        <span class="error">{{ $errors->first('password_confirmation') }}</span>
                        @endif
                    </div>
                </div>


                <div class="form-action mb-3">
                    <button type="submit" class="btn btn-primary btn-rounded btn-login">إعادة تعيين كلمة المرور</button>
                </div>
            </form>
        </div>
    </div>

@endsection
