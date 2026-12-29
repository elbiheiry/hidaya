<link rel="stylesheet" href="{{ asset('public/assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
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
                    <div class="col-md-4">
                        <label for="amount" class="control-label label-custom required">GCC {!! trans('admin_lang.amount') !!}</label>
                        <div class="form-group @if ($errors->has('amount')) has-error @endif">
                            {!! Form::text('gcc_amount',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.amount"))])!!}
                            @if ($errors->has('amount'))<span class="error">{{ $errors->first('gcc_amount') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="amount" class="control-label label-custom required">Egypt {!! trans('admin_lang.amount') !!}</label>
                        <div class="form-group @if ($errors->has('amount')) has-error @endif">
                            {!! Form::text('egypt_amount',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.amount"))])!!}
                            @if ($errors->has('amount'))<span class="error">{{ $errors->first('gcc_amount') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="amount" class="control-label label-custom required">Other {!! trans('admin_lang.amount') !!}</label>
                        <div class="form-group @if ($errors->has('amount')) has-error @endif">
                            {!! Form::text('other_amount',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.amount"))])!!}
                            @if ($errors->has('amount'))<span class="error">{{ $errors->first('gcc_amount') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="validity" class="control-label label-custom required">{!! trans('admin_lang.validity') !!}</label>
                        <div class="form-group @if ($errors->has('validity')) has-error @endif">
                            {!! Form::text('validity',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.validity"))])!!}
                            @if ($errors->has('validity'))<span class="error">{{ $errors->first('validity') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="discount" class="control-label label-custom required">{!! trans('admin_lang.discount') !!}</label>
                        <div class="form-group @if ($errors->has('discount')) has-error @endif">
                            {!! Form::text('discount',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.discount"))])!!}
                            @if ($errors->has('discount'))<span class="error">{{ $errors->first('discount') }}</span>@endif
                        </div>
                    </div>
                </div>
                <label for="en_description" class="control-label label-custom required">{!! trans('admin_lang.en_description') !!}*</label>
                <div class="form-group @if ($errors->has('en_description')) has-error @endif">
                    {!! Form::textarea('en_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.en_description"))])!!}
                    @if ($errors->has('en_description'))<span class="error">{{ $errors->first('en_description') }}</span>@endif
                </div>
                <label for="ar_description" class="control-label label-custom required">{!! trans('admin_lang.ar_description') !!}*</label>
                <div class="form-group @if ($errors->has('ar_description')) has-error @endif">
                    {!! Form::textarea('ar_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ar_description"))])!!}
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
            <div class="card-action">
                <button type="submit" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                <a href="{{ routeUser($pagePath.'.index') }}"><button type="button" class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
            </div>   
        </div>
	</div>
</div>
<?php $title = isset($sdata->title) ? $sdata->title : ''; ?>
@section('script')
<script type="text/javascript" src="{{ asset('public/assets/ckeditor/ckeditor.js') }}"></script>

<script src="{{ asset('public/assets/js/fileinput.js') }}" type="text/javascript"></script>
<script type="text/javascript">
    $(document).ready(function () {
        $('.form_submit').click(function () {
            validateion({
                title: 'required',
            });
            if ($('.upload_submit').valid()) {
                $(".loding_img").show();
                $('.upload_submit').submit();
            }
        });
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
    });
    $("#file-1").fileinput({
    	initialPreview: url1,
        initialPreviewAsData: true,
        initialPreviewConfig: [
        {caption: "<?php echo $title ?>", downloadUrl: url1, size: 930321, width: "120px", key: 1},
        ],
        allowedFileExtensions: ['jpeg','jpg', 'png', 'gif'],
        overwriteInitial: true,
        maxFileSize: 2000,
        maxFilesNum: 1,
        showRemove: false,
        showUpload: false,
        browseClass: "btn btn-success",
        browseLabel: "Browse",
        slugCallback: function (filename) {
        	return filename.replace('(', '_').replace(']', '_');
        }
    });
</script>
@endsection
@section('styles')
<style>
    .file-actions .file-footer-buttons, .file-thumbnail-footer .file-upload-indicator { display: none}
    .btn.btn-file { padding: .65rem 1.4rem;background: #31ce36 !important; border-color: #31ce36 !important;font-size: 14px;color: #fff !important; }
    .close.fileinput-remove, .file-thumbnail-footer{ display: none}
</style>
<link href="{{ asset('public/assets/css/fileinput.css') }}" media="all" rel="stylesheet" type="text/css"/>
@endsection
