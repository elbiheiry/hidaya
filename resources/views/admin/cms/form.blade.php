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
                <div class="form-group loaction_class @if ($errors->has('en_content')) has-error @endif">
                    <label for="en_content" class="control-label required">{{ trans("admin_lang.en_description") }}</label>
                    {{ Form::textarea('en_content',null,['class'=>'form-control','id'=>'en_content','placeholder'=>trans("admin_lang.description")])}}
                    @if ($errors->has('en_content'))<span class="error">{{ $errors->first('en_content') }}</span>@endif
                </div>
                <div class="form-group loaction_class @if ($errors->has('ar_content')) has-error @endif">
                    <label for="ar_content" class="control-label required">{{ trans("admin_lang.ar_description") }}</label>
                    {{ Form::textarea('ar_content',null,['class'=>'form-control','id'=>'ar_content','placeholder'=>trans("admin_lang.description")])}}
                    @if ($errors->has('ar_content'))<span class="error">{{ $errors->first('ar_content') }}</span>@endif
                </div>
                <div class="form-group loaction_class @if ($errors->has('fr_content')) has-error @endif">
                    <label for="fr_content" class="control-label required">{{ trans("admin_lang.fr_description") }}</label>
                    {{ Form::textarea('fr_content',null,['class'=>'form-control','id'=>'fr_content','placeholder'=>trans("admin_lang.description")])}}
                    @if ($errors->has('fr_content'))<span class="error">{{ $errors->first('fr_content') }}</span>@endif
                </div>
                <div class="form-group loaction_class @if ($errors->has('ur_content')) has-error @endif">
                    <label for="ur_content" class="control-label required">{{ trans("admin_lang.ur_description") }}</label>
                    {{ Form::textarea('ur_content',null,['class'=>'form-control','id'=>'ur_content','placeholder'=>trans("admin_lang.description")])}}
                    @if ($errors->has('ur_content'))<span class="error">{{ $errors->first('ur_content') }}</span>@endif
                </div>
                <div class="form-group loaction_class @if ($errors->has('hi_content')) has-error @endif">
                    <label for="hi_content" class="control-label required">{{ trans("admin_lang.hi_description") }}</label>
                    {{ Form::textarea('hi_content',null,['class'=>'form-control','id'=>'hi_content','placeholder'=>trans("admin_lang.description")])}}
                    @if ($errors->has('hi_content'))<span class="error">{{ $errors->first('hi_content') }}</span>@endif
                </div>
                <div class="form-group loaction_class @if ($errors->has('id_content')) has-error @endif">
                    <label for="id_content" class="control-label required">{{ trans("admin_lang.id_description") }}</label>
                    {{ Form::textarea('id_content',null,['class'=>'form-control','id'=>'id_content','placeholder'=>trans("admin_lang.description")])}}
                    @if ($errors->has('id_content'))<span class="error">{{ $errors->first('id_content') }}</span>@endif
                </div>
                <div class="form-group loaction_class @if ($errors->has('ms_content')) has-error @endif">
                    <label for="ms_content" class="control-label required">{{ trans("admin_lang.ms_description") }}</label>
                    {{ Form::textarea('ms_content',null,['class'=>'form-control','id'=>'ms_content','placeholder'=>trans("admin_lang.description")])}}
                    @if ($errors->has('ms_content'))<span class="error">{{ $errors->first('ms_content') }}</span>@endif
                </div>
                <div class="form-group loaction_class @if ($errors->has('tr_content')) has-error @endif">
                    <label for="tr_content" class="control-label required">{{ trans("admin_lang.tr_description") }}</label>
                    {{ Form::textarea('tr_content',null,['class'=>'form-control','id'=>'tr_content','placeholder'=>trans("admin_lang.description")])}}
                    @if ($errors->has('tr_content'))<span class="error">{{ $errors->first('tr_content') }}</span>@endif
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
    $('.form_submit').click(function () {
        validateion({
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
            },
            en_content: {
                required: true,
            },
            ar_content: {
                required: true,
            },
        });
        if ($('.upload_submit').valid()) {
            $(".loding_img").show();
            $('.upload_submit').submit();
        }
    });
    CKEDITOR.replace('en_content', {
        toolbar: [
            {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
            {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
            {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
            {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
        ]
    });
    CKEDITOR.replace('ar_content', {
        toolbar: [
            {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
            {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
            {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
            {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
        ]
    });
    CKEDITOR.replace('fr_content', {
        toolbar: [
            {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
            {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
            {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
            {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
        ]
    });
    CKEDITOR.replace('ur_content', {
        toolbar: [
            {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
            {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
            {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
            {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
        ]
    });
    CKEDITOR.replace('hi_content', {
        toolbar: [
            {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
            {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
            {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
            {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
        ]
    });
    CKEDITOR.replace('id_content', {
        toolbar: [
            {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
            {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
            {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
            {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
        ]
    });
    CKEDITOR.replace('ms_content', {
        toolbar: [
            {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
            {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
            {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
            {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
        ]
    });
    CKEDITOR.replace('tr_content', {
        toolbar: [
            {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
            {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
            {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
            {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
        ]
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