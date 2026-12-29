<link rel="stylesheet" href="{{ asset('public/assets/css/intlTelInput.css') }}">
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <label for="en_title" class="control-label label-custom required">{!! trans('admin_lang.en_title') !!}*</label>
                <div class="form-group @if ($errors->has('en_title')) has-error @endif">
                    {!! Form::text('en_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.en_title"))])!!}
                    @if ($errors->has('en_title'))<span class="error">{{ $errors->first('en_title') }}</span>@endif
                </div>
            </div>
            <div class="col-md-6">
                <label for="ar_title" class="control-label label-custom required">{!! trans('admin_lang.ar_title') !!}*</label>
                <div class="form-group @if ($errors->has('ar_title')) has-error @endif">
                    {!! Form::text('ar_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ar_title"))])!!}
                    @if ($errors->has('ar_title'))<span class="error">{{ $errors->first('ar_title') }}</span>@endif
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <label for="fr_title" class="control-label label-custom required">{!! trans('admin_lang.fr_title') !!}*</label>
                <div class="form-group @if ($errors->has('fr_title')) has-error @endif">
                    {!! Form::text('fr_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.fr_title"))])!!}
                    @if ($errors->has('fr_title'))<span class="error">{{ $errors->first('fr_title') }}</span>@endif
                </div>
            </div>
            <div class="col-md-6">
                <label for="ur_title" class="control-label label-custom required">{!! trans('admin_lang.ur_title') !!}*</label>
                <div class="form-group @if ($errors->has('ur_title')) has-error @endif">
                    {!! Form::text('ur_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ur_title"))])!!}
                    @if ($errors->has('ur_title'))<span class="error">{{ $errors->first('ur_title') }}</span>@endif
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <label for="hi_title" class="control-label label-custom required">{!! trans('admin_lang.hi_title') !!}*</label>
                <div class="form-group @if ($errors->has('hi_title')) has-error @endif">
                    {!! Form::text('hi_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.hi_title"))])!!}
                    @if ($errors->has('hi_title'))<span class="error">{{ $errors->first('hi_title') }}</span>@endif
                </div>
            </div>
            <div class="col-md-6">
                <label for="id_title" class="control-label label-custom required">{!! trans('admin_lang.id_title') !!}*</label>
                <div class="form-group @if ($errors->has('id_title')) has-error @endif">
                    {!! Form::text('id_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.id_title"))])!!}
                    @if ($errors->has('id_title'))<span class="error">{{ $errors->first('id_title') }}</span>@endif
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <label for="ms_title" class="control-label label-custom required">{!! trans('admin_lang.ms_title') !!}*</label>
                <div class="form-group @if ($errors->has('ms_title')) has-error @endif">
                    {!! Form::text('ms_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ms_title"))])!!}
                    @if ($errors->has('ms_title'))<span class="error">{{ $errors->first('ms_title') }}</span>@endif
                </div>
            </div>
            <div class="col-md-6">
                <label for="tr_title" class="control-label label-custom required">{!! trans('admin_lang.tr_title') !!}*</label>
                <div class="form-group @if ($errors->has('tr_title')) has-error @endif">
                    {!! Form::text('tr_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.tr_title"))])!!}
                    @if ($errors->has('tr_title'))<span class="error">{{ $errors->first('tr_title') }}</span>@endif
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12 col-lg-12">
                <div class="form-group loaction_class @if ($errors->has('content')) has-error @endif">
                    <label for="en_description" class="control-label required">{{ trans("admin_lang.en_description") }}</label>
                    {{ Form::textarea('en_description',null,['class'=>'form-control','id'=>'en_description','placeholder'=>trans("admin_lang.en_description")])}}
                    @if ($errors->has('en_description'))<span class="error">{{ $errors->first('en_description') }}</span>@endif
                </div> 
                <div class="form-group loaction_class @if ($errors->has('content')) has-error @endif">
                    <label for="ar_description" class="control-label required">{{ trans("admin_lang.ar_description") }}</label>
                    {{ Form::textarea('ar_description',null,['class'=>'form-control','id'=>'ar_description','placeholder'=>trans("admin_lang.ar_description")])}}
                    @if ($errors->has('ar_description'))<span class="error">{{ $errors->first('ar_description') }}</span>@endif
                </div>
                <label for="fr_description" class="control-label label-custom required">{!! trans('admin_lang.fr_description') !!}*</label>
                <div class="form-group @if ($errors->has('fr_description')) has-error @endif">
                    {!! Form::textarea('fr_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.fr_description"))])!!}
                    @if ($errors->has('fr_description'))<span class="error">{{ $errors->first('fr_description') }}</span>@endif
                </div>
                <label for="ur_description" class="control-label label-custom required">{!! trans('admin_lang.ur_description') !!}*</label>
                <div class="form-group @if ($errors->has('ur_description')) has-error @endif">
                    {!! Form::textarea('ur_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ur_description"))])!!}
                    @if ($errors->has('ur_description'))<span class="error">{{ $errors->first('ur_description') }}</span>@endif
                </div>
                <label for="hi_description" class="control-label label-custom required">{!! trans('admin_lang.hi_description') !!}*</label>
                <div class="form-group @if ($errors->has('hi_description')) has-error @endif">
                    {!! Form::textarea('hi_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.hi_description"))])!!}
                    @if ($errors->has('hi_description'))<span class="error">{{ $errors->first('hi_description') }}</span>@endif
                </div>
                <label for="id_description" class="control-label label-custom required">{!! trans('admin_lang.id_description') !!}*</label>
                <div class="form-group @if ($errors->has('id_description')) has-error @endif">
                    {!! Form::textarea('id_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.id_description"))])!!}
                    @if ($errors->has('id_description'))<span class="error">{{ $errors->first('id_description') }}</span>@endif
                </div>
                <label for="ms_description" class="control-label label-custom required">{!! trans('admin_lang.ms_description') !!}*</label>
                <div class="form-group @if ($errors->has('ms_description')) has-error @endif">
                    {!! Form::textarea('ms_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ms_description"))])!!}
                    @if ($errors->has('ms_description'))<span class="error">{{ $errors->first('ms_description') }}</span>@endif
                </div>
                <label for="tr_description" class="control-label label-custom required">{!! trans('admin_lang.tr_description') !!}*</label>
                <div class="form-group @if ($errors->has('tr_description')) has-error @endif">
                    {!! Form::textarea('tr_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.tr_description"))])!!}
                    @if ($errors->has('tr_description'))<span class="error">{{ $errors->first('tr_description') }}</span>@endif
                </div>
            </div>                                                         
        </div>
    </div>
    <div class="card-action">
        <button type="submit" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
        <a href="{{ routeUser($pagePath.'.index') }}"><button type="button" class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
    </div>
</div>
@section('script')
<script type="text/javascript" src="{{ asset('public/assets/ckeditor/ckeditor.js') }}"></script>
<script type="text/javascript">
    $(document).ready(function () {
        CKEDITOR.replace('en_description', {
            toolbar: [
                {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
                {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
                {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
                {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
            ]
        });
        CKEDITOR.replace('ar_description', {
            toolbar: [
                {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
                {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
                {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
                {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
            ]
        });
        CKEDITOR.replace('fr_description', {
            toolbar: [
                {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
                {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
                {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
                {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
            ]
        });
        CKEDITOR.replace('ur_description', {
            toolbar: [
                {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
                {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
                {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
                {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
            ]
        });
        CKEDITOR.replace('hi_description', {
            toolbar: [
                {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
                {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
                {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
                {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
            ]
        });
        CKEDITOR.replace('id_description', {
            toolbar: [
                {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
                {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
                {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
                {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
            ]
        });
        CKEDITOR.replace('ms_description', {
            toolbar: [
                {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
                {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
                {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
                {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
            ]
        });
        CKEDITOR.replace('tr_description', {
            toolbar: [
                {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
                {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
                {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
                {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
            ]
        });
        $('.form_submit').click(function () {
            $(".upload_submit").validate({
                highlight: function (element) {
                    $(element).closest('.form-group').addClass('has-error');
                },
                unhighlight: function (element) {
                    $(element).closest('.form-group').removeClass('has-error');
                },
                rules: {
                    en_title: {
                        required: true,
                        maxlength: 250,
                    },
                    ar_title: {
                        required: true,
                        maxlength: 250,
                    },
                    fr_title: {
                        required: true,
                        maxlength: 250,
                    },
                    ur_title: {
                        required: true,
                        maxlength: 250,
                    },
                    hi_title: {
                        required: true,
                        maxlength: 250,
                    },
                    id_title: {
                        required: true,
                        maxlength: 250,
                    },
                    ms_title: {
                        required: true,
                        maxlength: 250,
                    },
                    tr_title: {
                        required: true,
                        maxlength: 250,
                    }
                },
                messages: {
                    en_title: {
                        required: "please enter title",
                        maxlength: "You can not enter more than 250 characters.",
                    },
                    ar_title: {
                        required: "please enter title",
                        maxlength: "You can not enter more than 250 characters.",
                    },
                    fr_title: {
                        required: "please enter title",
                        maxlength: "You can not enter more than 250 characters.",
                    },
                    ur_title: {
                        required: "please enter title",
                        maxlength: "You can not enter more than 250 characters.",
                    },
                    hi_title: {
                        required: "please enter title",
                        maxlength: "You can not enter more than 250 characters.",
                    },
                    id_title: {
                        required: "please enter title",
                        maxlength: "You can not enter more than 250 characters.",
                    },
                    ms_title: {
                        required: "please enter title",
                        maxlength: "You can not enter more than 250 characters.",
                    },
                    tr_title: {
                        required: "please enter title",
                        maxlength: "You can not enter more than 250 characters.",
                    },
                }
            });
            if ($('.upload_submit').valid()) {
                $('.upload_submit').submit();
            }
        });
    });
</script>
<style>
    .upload_submit label.error {
        width: auto;
        display: inline;
        font-weight: 500;
    }   
</style>
@endsection