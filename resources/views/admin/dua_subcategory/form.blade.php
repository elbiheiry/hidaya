<link rel="stylesheet" href="{{ asset('public/assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <label for="dua_category" class="control-label label-custom required">{!! trans('admin_lang.dua_category') !!}*</label>
                        <div class="form-group @if ($errors->has('dua_category_id')) has-error @endif">
                            {!! Form::select('dua_category_id',$categories,null,['class'=>'form-control select2','placeholder'=>(trans("admin_lang.select_dua_categorry"))])!!}
                            @if ($errors->has('dua_category_id'))<span class="error">{{ $errors->first('dua_category_id') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="audio" class="control-label label-custom required">{!! trans('admin_lang.file') !!}* <small> ({!! trans('admin_lang.dua_audio_note') !!})</small></label>
                        <div class="form-group @if ($errors->has('audio')) has-error @endif">
                            {{ Form::file('audio',['class'=>'form-control','id'=>'audio'])}}
                            @if ($errors->has('audio'))<span class="error">{{ $errors->first('audio') }}</span>@endif
                        </div>
                        @if(!empty($sdata) && basename($sdata->audio)!='')
                        <a href="{{$sdata->audio}}" target="_blank">View File</a>
                        @endif
                    </div>
                </div>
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
                    <div class="col-md-6">
                        <label for="en_description" class="control-label label-custom required">{!! trans('admin_lang.en_description') !!}*</label>
                        <div class="form-group @if ($errors->has('en_description')) has-error @endif">
                            {!! Form::textarea('en_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.en_description"))])!!}
                            @if ($errors->has('en_description'))<span class="error">{{ $errors->first('en_description') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ar_description" class="control-label label-custom required">{!! trans('admin_lang.ar_description') !!}*</label>
                        <div class="form-group @if ($errors->has('ar_description')) has-error @endif">
                            {!! Form::textarea('ar_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ar_description"))])!!}
                            @if ($errors->has('ar_description'))<span class="error">{{ $errors->first('ar_description') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="fr_description" class="control-label label-custom required">{!! trans('admin_lang.fr_description') !!}*</label>
                        <div class="form-group @if ($errors->has('fr_description')) has-error @endif">
                            {!! Form::textarea('fr_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.fr_description"))])!!}
                            @if ($errors->has('fr_description'))<span class="error">{{ $errors->first('fr_description') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ur_description" class="control-label label-custom required">{!! trans('admin_lang.ur_description') !!}*</label>
                        <div class="form-group @if ($errors->has('ur_description')) has-error @endif">
                            {!! Form::textarea('ur_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ur_description"))])!!}
                            @if ($errors->has('ur_description'))<span class="error">{{ $errors->first('ur_description') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="hi_description" class="control-label label-custom required">{!! trans('admin_lang.hi_description') !!}*</label>
                        <div class="form-group @if ($errors->has('hi_description')) has-error @endif">
                            {!! Form::textarea('hi_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.hi_description"))])!!}
                            @if ($errors->has('hi_description'))<span class="error">{{ $errors->first('hi_description') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="id_description" class="control-label label-custom required">{!! trans('admin_lang.id_description') !!}*</label>
                        <div class="form-group @if ($errors->has('id_description')) has-error @endif">
                            {!! Form::textarea('id_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.id_description"))])!!}
                            @if ($errors->has('id_description'))<span class="error">{{ $errors->first('id_description') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="ms_description" class="control-label label-custom required">{!! trans('admin_lang.ms_description') !!}*</label>
                        <div class="form-group @if ($errors->has('ms_description')) has-error @endif">
                            {!! Form::textarea('ms_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ms_description"))])!!}
                            @if ($errors->has('ms_description'))<span class="error">{{ $errors->first('ms_description') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="tr_description" class="control-label label-custom required">{!! trans('admin_lang.tr_description') !!}*</label>
                        <div class="form-group @if ($errors->has('tr_description')) has-error @endif">
                            {!! Form::textarea('tr_description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.tr_description"))])!!}
                            @if ($errors->has('tr_description'))<span class="error">{{ $errors->first('tr_description') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="reciter_id" class="control-label label-custom required">{!! trans('admin_lang.reciter') !!}<small> ({!! trans('admin_lang.dua_reciter_note') !!})</small></label>
                <div class="form-group @if ($errors->has('reciter_id')) has-error @endif">
                    {!! Form::select('reciter_id',$reciters,null,['class'=>'form-control select2','placeholder'=>(trans("admin_lang.select_reciter"))])!!}
                    @if ($errors->has('reciter_id'))<span class="error">{{ $errors->first('reciter_id') }}</span>@endif
                </div>
                    </div>
                    <div class="col-md-6">
                        
                    </div>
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
<script src="{{ asset('public/assets/js/fileinput.js') }}" type="text/javascript"></script>
<script type="text/javascript">
    $(document).ready(function () {
        $('.form_submit').click(function () {
            validateion({
                en_title: 'required',
                ar_title: 'required',
                fr_title: 'required',
                ur_title: 'required',
                hi_title: 'required',
                id_title: 'required',
                ms_title: 'required',
                tr_title: 'required',
                en_description: 'required',
                ar_description: 'required',
                fr_description: 'required',
                ur_description: 'required',
                hi_description: 'required',
                id_description: 'required',
                ms_description: 'required',
                tr_description: 'required',
                dua_category_id: 'required',
            });
            if ($('.upload_submit').valid()) {
                $(".loding_img").show();
                $('.upload_submit').submit();
            }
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
